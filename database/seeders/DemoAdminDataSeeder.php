<?php

namespace Database\Seeders;

use App\Enums\DistributorStatus;
use App\Enums\FaultType;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Distributor;
use App\Models\Export;
use App\Models\Fault;
use App\Models\Machine;
use App\Models\MachineAllocation;
use App\Models\MachineApplication;
use App\Models\Payment;
use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Fills the admin panel: extra users and companies, operators, applications, allocations, payments, faults,
 * audit log, settings and exports. Reads database/data/demo_people.json, demo_authority.json and demo_activity.json.
 * Run after DemoMachinesSeeder. Safe to run repeatedly. DEV ONLY: every demo login uses the password "password".
 */
class DemoAdminDataSeeder extends Seeder
{
    private array $users = [];      // key => User (regular users)

    private array $companies = [];  // key => Distributor

    private array $operators = [];  // user_code => User

    public function run(): void
    {
        $people = $this->json('demo_people');
        $authority = $this->json('demo_authority');
        $activity = $this->json('demo_activity');

        $this->companies = [
            'pran' => Distributor::where('email', 'pran@vendigo.test')->firstOrFail(),
            'akij' => Distributor::where('email', 'akij@vendigo.test')->firstOrFail(),
        ];

        $this->people($people);
        $this->authority($authority);
        $this->activity($activity);
    }

    private function json(string $name): array
    {
        return json_decode(file_get_contents(database_path("data/{$name}.json")), true);
    }

    private function user(string $email, string $name, Role $role, array $extra = []): User
    {
        $user = User::firstOrNew(['email' => $email])->forceFill(array_merge([
            'name' => $name,
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
            'role' => $role,
        ], $extra));
        $user->save();

        return $user;
    }

    private function people(array $p): void
    {
        foreach ($p['users'] as $u) {
            $this->users[$u['key']] = $this->user($u['email'], $u['name'], Role::User, ['phone' => $u['phone']]);
        }

        foreach ($p['companies'] as $c) {
            $owner = $this->user($c['owner_email'], $c['owner_name'], Role::Distributor);
            $this->companies[$c['key']] = Distributor::updateOrCreate(['owner_user_id' => $owner->id], [
                'company_name' => $c['company_name'], 'brand' => $c['brand'], 'trade_license_no' => $c['trade_license_no'],
                'tin' => $c['tin'], 'address' => $c['address'], 'phone' => $c['phone'], 'email' => $c['owner_email'],
                'status' => DistributorStatus::from($c['status']), 'review_note' => $c['review_note'] ?? null,
                'reviewed_by' => $c['status'] === 'pending' ? null : User::where('role', Role::Admin->value)->value('id'),
                'reviewed_at' => $c['status'] === 'pending' ? null : now()->subDays($c['days_ago']),
                'created_at' => now()->subDays($c['days_ago'] + 1),
            ]);
        }

        foreach ($p['operators'] as $o) {
            $company = $this->companies[$o['company']];
            $op = $this->user($o['email'], $o['name'], Role::Operator, [
                'phone' => $o['phone'], 'user_code' => $o['user_code'], 'distributor_id' => $company->id,
            ]);
            $this->operators[$o['user_code']] = $op;
            Machine::withoutTenancy()->whereIn('code', $o['machines'])->update(['assigned_operator_id' => $op->id]);
        }
    }

    private function authority(array $a): void
    {
        $admin = User::where('role', Role::Admin->value)->first();
        $machines = Machine::withoutTenancy()->pluck('id', 'code');
        $applications = [];

        foreach ($a['applications'] as $row) {
            $reviewed = in_array($row['status'], ['approved', 'rejected', 'more_info_requested', 'paid'], true);
            $applications[$row['machine']] = MachineApplication::updateOrCreate(
                ['applicant_user_id' => $this->users[$row['user']]->id, 'machine_id' => $machines[$row['machine']]],
                [
                    'business_name' => $row['business_name'], 'business_type' => $row['business_type'], 'trade_license_no' => $row['trade_license_no'],
                    'address' => $row['address'], 'phone' => $row['phone'], 'message' => $row['message'], 'status' => $row['status'],
                    'admin_note' => $row['admin_note'] ?? null, 'reviewed_by' => $reviewed ? $admin?->id : null,
                    'reviewed_at' => $reviewed ? now()->subDays(max(0, $row['days_ago'] - 1)) : null, 'created_at' => now()->subDays($row['days_ago']),
                ],
            );
        }

        $allocations = [];
        foreach ($a['allocations'] as $row) {
            $machine = Machine::withoutTenancy()->where('code', $row['machine'])->firstOrFail();
            $allocations[$row['machine']] = MachineAllocation::withoutTenancy()->updateOrCreate(
                ['machine_id' => $machine->id],
                [
                    'distributor_id' => $machine->distributor_id, 'status' => $row['status'],
                    'starts_at' => now()->subDays($row['starts_days_ago']), 'valid_until' => now()->addDays($row['valid_in_days']),
                    'fee_waived' => $row['fee_waived'] ?? false, 'suspended_reason' => $row['suspended_reason'] ?? null,
                ],
            );
        }

        foreach ($a['payments'] as $i => $row) {
            $n = str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT);
            $payer = $this->companies[$row['payer']]->owner;
            $allocation = $allocations[$row['machine']];
            $paid = $row['status'] === 'paid';

            Payment::withoutTenancy()->updateOrCreate(['tran_id' => "DEMO-TRX-{$n}"], [
                'payer_user_id' => $payer->id, 'distributor_id' => $this->companies[$row['payer']]->id,
                'payable_type' => $allocation->getMorphClass(), 'payable_id' => $allocation->id,
                'kind' => $row['kind'], 'amount' => $row['amount'], 'currency' => 'BDT', 'gateway' => 'sslcommerz', 'method' => $row['method'],
                'val_id' => $paid ? "DEMO-VAL-{$n}" : null, 'status' => $row['status'],
                'paid_at' => $paid ? now()->subDays($row['days_ago']) : null, 'receipt_no' => $paid ? "RCPT-DEMO-{$n}" : null,
                'created_at' => now()->subDays($row['days_ago']),
            ]);
        }
    }

    private function activity(array $a): void
    {
        $admin = User::where('role', Role::Admin->value)->first();
        $machines = Machine::withoutTenancy()->get()->keyBy('code');

        foreach ($a['faults'] as $f) {
            $machine = $machines[$f['machine']];
            $created = now()->subDays($f['days_ago']);
            $type = FaultType::from($f['type']);
            Fault::withoutTenancy()->updateOrCreate(['machine_id' => $machine->id, 'description' => $f['description']], [
                'distributor_id' => $machine->distributor_id,
                'reported_by' => ($f['reporter'] ?? null) ? $this->users[$f['reporter']]->id : null,
                'reporter_name' => $f['reporter_name'] ?? null, 'reporter_contact' => $f['reporter_contact'] ?? null,
                'source' => $f['source'], 'type' => $type->value, 'category' => $type->category()->value, 'severity' => $f['severity'],
                'status' => $f['status'], 'assigned_to' => ($f['assigned'] ?? null) ? $this->operators[$f['assigned']]->id : null,
                'escalated_at' => $f['status'] === 'escalated' ? $created->copy()->addHours(5) : null,
                'resolution_notes' => $f['resolution_notes'] ?? null,
                'resolved_at' => isset($f['resolved_days_ago']) ? now()->subDays($f['resolved_days_ago']) : null,
                'closed_at' => isset($f['closed_days_ago']) ? now()->subDays($f['closed_days_ago']) : null,
                'closed_by' => isset($f['closed_days_ago']) ? $admin?->id : null,
                'created_at' => $created,
            ]);
        }

        // Audit rows carry a marker in user_agent so a re-run replaces them instead of duplicating.
        AuditLog::where('user_agent', 'vendigo-demo-seed')->delete();
        foreach ($a['audit'] as $row) {
            $user = User::where('email', $row['user'])->first();
            $machine = ($row['subject_machine'] ?? null) ? $machines[$row['subject_machine']] : null;
            $company = ($row['company'] ?? null) ? $this->companies[$row['company']] : null;
            AuditLog::forceCreate([
                'user_id' => $user?->id, 'distributor_id' => $company?->id, 'action' => $row['action'],
                'subject_type' => $machine ? $machine->getMorphClass() : ($company ? $company->getMorphClass() : null),
                'subject_id' => $machine?->id ?? $company?->id, 'meta' => $row['meta'],
                'ip' => '127.0.0.1', 'user_agent' => 'vendigo-demo-seed', 'created_at' => now()->subHours($row['hours_ago']),
            ]);
        }

        $settings = app(SettingsService::class);
        foreach ($a['settings']['platform'] as $key => $value) {
            $settings->set($key, $value);
        }
        foreach ($a['settings']['companies'] as $company => $values) {
            foreach ($values as $key => $value) {
                $settings->set($key, $value, $this->companies[$company]->id);
            }
        }

        foreach ($a['exports'] as $e) {
            Export::withoutTenancy()->updateOrCreate(
                ['user_id' => User::where('email', $e['user'])->value('id'), 'dataset' => $e['dataset'], 'format' => $e['format'], 'status' => $e['status']],
                ['distributor_id' => ($e['company'] ?? null) ? $this->companies[$e['company']]->id : null, 'created_at' => now()->subDays($e['days_ago'])],
            );
        }
    }
}
