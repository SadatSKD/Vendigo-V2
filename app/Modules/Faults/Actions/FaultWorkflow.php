<?php

namespace App\Modules\Faults\Actions;

use App\Enums\FaultCategory;
use App\Enums\FaultSource;
use App\Enums\FaultStatus;
use App\Enums\FaultType;
use App\Enums\Role;
use App\Enums\Severity;
use App\Enums\UserStatus;
use App\Events\FaultUpdated;
use App\Models\Fault;
use App\Models\Machine;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\NotificationService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * M1-3 Fault reporting and handling workflow · owner: Member 1 · Eeshan.
 *
 * The only place a fault changes. Every step checks WHO may do it and FROM WHICH status, then saves,
 * writes the audit log, notifies the right people and broadcasts FaultUpdated (open pages refresh live).
 *
 *   report      anyone (guest via QR too)        -> Reported (minor) | Escalated (hardware, or a pool machine)
 *   assign      company owner / admin            Reported|Assigned -> Assigned          (minor faults only)
 *   escalate    company owner / assigned operator Reported|Assigned -> Escalated        (hand to Vendigo)
 *   resolve     company owner / admin / assignee Reported|Assigned -> Resolved          (notes required)
 *               admin only                       Escalated         -> Resolved
 *   close       admin; company owner if never escalated   Resolved -> Closed
 *
 * Anything else (close before resolve, assign a hardware fault, ...) is refused with a clear message.
 */
class FaultWorkflow
{
    public function __construct(private NotificationService $notifications, private AuditLogger $audit) {}

    /** @param array{type: string, severity: string, description: string, reporter_name?: ?string, reporter_contact?: ?string} $data */
    public function report(Machine $machine, array $data, ?User $by, FaultSource $source): Fault
    {
        $type = FaultType::from($data['type']);
        // Hardware goes straight to Vendigo; so does anything on a pool machine (no company to handle it).
        $toVendigo = $type->category() === FaultCategory::Hardware || $machine->distributor_id === null;

        $fault = Fault::withoutTenancy()->create([
            'machine_id' => $machine->id,
            'distributor_id' => $machine->distributor_id,
            'reported_by' => $by?->id,
            'reporter_name' => $by?->name ?? ($data['reporter_name'] ?? null),
            'reporter_contact' => $by ? null : ($data['reporter_contact'] ?? null),
            'source' => $source,
            'type' => $type,
            'category' => $type->category(),
            'severity' => Severity::from($data['severity']),
            'description' => trim($data['description']),
            'status' => $toVendigo ? FaultStatus::Escalated : FaultStatus::Reported,
            'escalated_at' => $toVendigo ? now() : null,
        ]);
        $fault->setRelation('machine', $machine);

        $this->audit->log('fault.reported', $fault, [
            'machine' => $machine->code, 'type' => $type->value, 'category' => $type->category()->value,
            'severity' => $data['severity'], 'source' => $source->value, 'auto_escalated' => $toVendigo,
        ]);

        $summary = "{$type->label()} at {$machine->code}: ".str($fault->description)->limit(80);
        $this->tell($this->companyOwner($fault), 'fault.reported', "New fault on {$machine->code}", $summary, $fault);
        if ($toVendigo) {
            $this->tell($this->admins(), 'fault.escalated', "Fault needs Vendigo: {$machine->code}", $summary, $fault);
        }
        if ($by && $by->role === Role::User) {
            $this->tell($by, 'fault.update', 'Your fault report was received', "We are looking into {$machine->code}.", $fault);
        }

        FaultUpdated::dispatch($fault);

        return $fault;
    }

    public function assign(Fault $fault, User $operator, User $by): Fault
    {
        $this->allow($by->isAdmin() || $this->ownsCompany($by, $fault), 'Only the company or Vendigo can assign faults.');
        $this->from($fault, [FaultStatus::Reported, FaultStatus::Assigned], 'assigned');

        if ($fault->category === FaultCategory::Hardware) {
            $this->refuse('Hardware faults are handled by Vendigo and cannot be assigned to an operator.');
        }
        if (! $operator->isOperator() || $operator->distributor_id !== $fault->distributor_id || $operator->status !== UserStatus::Active) {
            throw ValidationException::withMessages(['operator_id' => 'Choose an active operator of the company that runs this machine.']);
        }

        $previous = $fault->assigned_to;
        $this->save($fault, ['status' => FaultStatus::Assigned, 'assigned_to' => $operator->id]);

        $this->audit->log('fault.assigned', $fault, ['operator' => $operator->user_code ?? $operator->name, 'previous_operator_id' => $previous]);
        $this->tell($operator, 'fault.assigned', 'Fault assigned to you', "{$fault->type->label()} at {$fault->machine->code}.", $fault);

        return $fault;
    }

    public function escalate(Fault $fault, User $by, ?string $reason = null): Fault
    {
        $this->allow($this->ownsCompany($by, $fault) || ($by->isOperator() && $fault->assigned_to === $by->id),
            'Only the company or the operator working on it can escalate this fault.');
        $this->from($fault, [FaultStatus::Reported, FaultStatus::Assigned], 'escalated');

        $this->save($fault, ['status' => FaultStatus::Escalated, 'escalated_at' => now()]);

        $this->audit->log('fault.escalated', $fault, ['reason' => $reason]);
        $this->tell($this->admins(), 'fault.escalated', "Fault escalated: {$fault->machine->code}",
            trim("{$fault->type->label()} escalated by {$by->name}. ".($reason ?? '')), $fault);

        return $fault;
    }

    public function resolve(Fault $fault, string $notes, User $by): Fault
    {
        if ($fault->status === FaultStatus::Escalated) {
            $this->allow($by->isAdmin(), 'Escalated faults are resolved by Vendigo.');
        } else {
            $this->from($fault, [FaultStatus::Reported, FaultStatus::Assigned], 'resolved');
            $this->allow($by->isAdmin() || $this->ownsCompany($by, $fault) || ($by->isOperator() && $fault->assigned_to === $by->id),
                'Only the assigned operator, the company or Vendigo can resolve this fault.');
        }

        $this->save($fault, ['status' => FaultStatus::Resolved, 'resolution_notes' => trim($notes), 'resolved_at' => now()]);

        $this->audit->log('fault.resolved', $fault, ['notes' => str($notes)->limit(200)->toString()]);
        $body = "{$fault->type->label()} at {$fault->machine->code} was fixed by {$by->name}.";
        if (! $this->ownsCompany($by, $fault)) {
            $this->tell($this->companyOwner($fault), 'fault.resolved', "Fault resolved on {$fault->machine->code}", $body.' Close it when you have checked.', $fault);
        }
        $this->tellReporter($fault, "Your report on {$fault->machine->code} was resolved.");

        return $fault;
    }

    public function close(Fault $fault, User $by): Fault
    {
        $this->from($fault, [FaultStatus::Resolved], 'closed');
        $this->allow($by->isAdmin() || ($this->ownsCompany($by, $fault) && $fault->escalated_at === null),
            $fault->escalated_at ? 'Vendigo closes faults it handled.' : 'Only the company or Vendigo can close this fault.');

        $this->save($fault, ['status' => FaultStatus::Closed, 'closed_at' => now(), 'closed_by' => $by->id]);

        $this->audit->log('fault.closed', $fault);
        $this->tellReporter($fault, "Your report on {$fault->machine->code} is closed. Thank you for telling us.");

        return $fault;
    }

    // ---- who / from where -------------------------------------------

    /** The steps this user may take on this fault right now (drives the buttons on the fault page). */
    public function actionsFor(Fault $fault, User $user): array
    {
        $s = $fault->status;
        $owner = $this->ownsCompany($user, $fault);
        $assignee = $user->isOperator() && $fault->assigned_to === $user->id;
        $open = in_array($s, [FaultStatus::Reported, FaultStatus::Assigned], true);

        return array_keys(array_filter([
            'assign' => $open && $fault->category === FaultCategory::Minor && ($owner || $user->isAdmin()) && $fault->distributor_id,
            'escalate' => $open && ($owner || $assignee),
            'resolve' => ($open && ($owner || $assignee || $user->isAdmin())) || ($s === FaultStatus::Escalated && $user->isAdmin()),
            'close' => $s === FaultStatus::Resolved && ($user->isAdmin() || ($owner && $fault->escalated_at === null)),
        ]));
    }

    /** Active operators of the fault's company, for the assign dropdown. */
    public function operatorsFor(Fault $fault): Collection
    {
        return User::where('distributor_id', $fault->distributor_id)->where('role', Role::Operator->value)
            ->where('status', UserStatus::Active->value)->orderBy('name')->get(['id', 'name', 'user_code']);
    }

    private function ownsCompany(User $user, Fault $fault): bool
    {
        return $user->isDistributor() && $fault->distributor_id !== null && $user->companyId() === $fault->distributor_id;
    }

    /** @param list<FaultStatus> $allowed */
    private function from(Fault $fault, array $allowed, string $to): void
    {
        if (! in_array($fault->status, $allowed, true)) {
            $need = collect($allowed)->map->label()->join(', ', ' or ');
            $this->refuse("This fault is {$fault->status->label()}. It can be {$to} only when it is {$need}.");
        }
    }

    private function allow(bool $ok, string $message): void
    {
        if (! $ok) {
            throw new AuthorizationException($message);
        }
    }

    private function refuse(string $message): never
    {
        throw ValidationException::withMessages(['status' => $message]);
    }

    /** Save under a row lock so two people clicking at once cannot both move the same fault. */
    private function save(Fault $fault, array $changes): void
    {
        DB::transaction(function () use ($fault, $changes) {
            $current = Fault::withoutTenancy()->whereKey($fault->id)->lockForUpdate()->toBase()->value('status'); // raw string
            if ($current !== $fault->status->value) {
                $this->refuse('Someone else changed this fault a moment ago. Reload the page and try again.');
            }
            $fault->forceFill($changes)->save();
        });

        $fault->loadMissing('machine');
        FaultUpdated::dispatch($fault);
    }

    // ---- notifications -------------------------------------------------

    private function admins(): Collection
    {
        return User::where('role', Role::Admin->value)->where('status', UserStatus::Active->value)->get();
    }

    private function companyOwner(Fault $fault): ?User
    {
        return $fault->distributor_id ? $fault->distributor()->withoutGlobalScopes()->first()?->owner : null;
    }

    private function tellReporter(Fault $fault, string $body): void
    {
        $reporter = $fault->reported_by ? User::find($fault->reported_by) : null;
        if ($reporter && $reporter->role === Role::User) {
            $this->tell($reporter, 'fault.update', 'Update on your fault report', $body, $fault);
        }
    }

    private function tell(User|Collection|null $to, string $type, string $title, string $body, Fault $fault): void
    {
        if ($to === null || ($to instanceof Collection && $to->isEmpty())) {
            return;
        }

        $this->notifications->send($to, $type, [
            'title' => $title,
            'body' => $body,
            'url' => route('faults.show', $fault),
            'fault_id' => $fault->id,
            'machine_id' => $fault->machine_id,
        ]);
    }
}
