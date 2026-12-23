{{--
    M1-3 Fault page · Member 1 · Eeshan. Same page for admin, company, operator and the reporter;
    the buttons shown come from FaultWorkflow::actionsFor() (who may do what, from which status).
    Status, progress, details and the action buttons are separate live regions: they refresh when anyone
    moves the fault (FaultUpdated). A region is only replaced when its HTML changes, so typed notes survive.
--}}
@php
    use App\Enums\FaultStatus;
    $steps = [FaultStatus::Reported, FaultStatus::Assigned, FaultStatus::Resolved, FaultStatus::Closed];
    $reached = fn (FaultStatus $s) => match ($s) {
        FaultStatus::Reported => true,
        FaultStatus::Assigned => $fault->assigned_to !== null || in_array($fault->status, [FaultStatus::Resolved, FaultStatus::Closed], true),
        FaultStatus::Resolved => in_array($fault->status, [FaultStatus::Resolved, FaultStatus::Closed], true),
        FaultStatus::Closed => $fault->status === FaultStatus::Closed,
        default => false,
    };
@endphp
<x-app-layout :title="'Fault #'.$fault->id" :crumbs="['Faults' => $back, '#'.$fault->id]">
    {{-- Keeps the page split into small live regions (one big region would re-render every minute
         as "5 minutes ago" ticks, and wipe typed notes). --}}
    <span data-no-live hidden></span>
    <x-ui.page-header :eyebrow="'Fault #'.$fault->id.' · '.$fault->machine->code" :title="$fault->type->label()" :subtitle="$fault->machine->name">
        <span data-live><x-ui.badge :status="$fault->status" dot /></span>
    </x-ui.page-header>

    @if ($errors->has('status'))
        <x-ui.alert type="error" class="mb-6">{{ $errors->first('status') }}</x-ui.alert>
    @endif

    {{-- Progress --}}
    <div data-live>
    <ol class="mb-6 grid grid-cols-4 gap-2" aria-label="Progress">
        @foreach ($steps as $s)
            <li class="rounded-xl border px-2 py-2 text-center text-[11px] font-extrabold uppercase italic tracking-wide sm:text-xs {{ $reached($s) ? 'border-brand/60 bg-brand/10 text-brand' : 'border-line text-subtle' }}">{{ $s->label() }}</li>
        @endforeach
    </ol>
    @if ($fault->escalated_at)
        <x-ui.alert type="warning" class="mb-6">
            {{ $fault->category->value === 'hardware' ? 'Hardware fault: handled by Vendigo.' : 'Escalated to Vendigo.' }}
            Since {{ $fault->escalated_at->format('d M Y, H:i') }}.
        </x-ui.alert>
    @endif
    </div>

    <div class="grid gap-6 lg:grid-cols-5">
        <div class="space-y-6 lg:col-span-3" data-live>
            <x-ui.card title="The problem">
                <p class="whitespace-pre-line text-sm leading-relaxed">{{ $fault->description }}</p>
                <div class="mt-4 flex flex-wrap gap-2">
                    <x-ui.badge :status="$fault->category" />
                    <x-ui.badge :status="$fault->severity" dot />
                    <x-ui.badge :status="$fault->source" />
                </div>
                <dl class="mt-5 grid gap-4 border-t border-line pt-4 text-sm sm:grid-cols-2">
                    <div><dt class="vnd-eyebrow">Machine</dt><dd class="mt-1 font-semibold">{{ $fault->machine->code }} · {{ $fault->machine->name }}</dd><dd class="text-xs text-muted">{{ $fault->machine->address }}</dd></div>
                    <div><dt class="vnd-eyebrow">Company</dt><dd class="mt-1">{{ $fault->distributor?->company_name ?? 'Vendigo pool' }}</dd></div>
                    <div><dt class="vnd-eyebrow">Reported by</dt><dd class="mt-1">{{ $fault->reporter?->name ?? $fault->reporter_name ?? 'A guest' }}</dd>
                        @if ($fault->reporter_contact && ! auth()->user()->isOperator())<dd class="text-xs text-muted">{{ $fault->reporter_contact }}</dd>@endif</div>
                    <div><dt class="vnd-eyebrow">Reported</dt><dd class="mt-1">{{ $fault->created_at->format('d M Y, H:i') }}</dd><dd class="text-xs text-muted">{{ $fault->created_at->diffForHumans() }}</dd></div>
                    <div><dt class="vnd-eyebrow">Assigned to</dt><dd class="mt-1">{{ $fault->assignee ? $fault->assignee->name.' ('.$fault->assignee->user_code.')' : '—' }}</dd></div>
                    @if ($fault->closed_at)
                        <div><dt class="vnd-eyebrow">Closed</dt><dd class="mt-1">{{ $fault->closed_at->format('d M Y, H:i') }} by {{ $fault->closer?->name }}</dd></div>
                    @endif
                </dl>
            </x-ui.card>

            @if ($fault->resolution_notes)
                <x-ui.card title="How it was fixed" :subtitle="$fault->resolved_at?->format('d M Y, H:i')">
                    <p class="whitespace-pre-line text-sm">{{ $fault->resolution_notes }}</p>
                </x-ui.card>
            @endif
        </div>

        {{-- Live on its own: the buttons change as soon as someone else moves the fault (e.g. Close appears
             after the operator resolves it). It only re-renders when the actions themselves change, never
             while you type, so half-typed notes are safe. --}}
        <div class="space-y-6 lg:col-span-2" data-live>
            @if (empty($actions))
                <x-ui.card title="Next step">
                    <p class="text-sm text-muted">
                        @switch($fault->status)
                            @case(FaultStatus::Closed) This fault is closed. Nothing left to do. @break
                            @case(FaultStatus::Escalated) Waiting for Vendigo's technicians. @break
                            @case(FaultStatus::Resolved) Fixed; waiting to be checked and closed. @break
                            @case(FaultStatus::Assigned) With {{ $fault->assignee?->name ?? 'an operator' }}; waiting for them to fix it. @break
                            @default Waiting for the company to handle it.
                        @endswitch
                    </p>
                </x-ui.card>
            @endif

            @if (in_array('assign', $actions, true))
                <x-ui.card title="{{ $fault->assigned_to ? 'Reassign' : 'Assign an operator' }}" subtitle="They see it on their phone and get a notification.">
                    @if ($operators->isEmpty())
                        <p class="text-sm text-muted">This company has no active operators yet.</p>
                    @else
                        <form method="POST" action="{{ route('faults.assign', $fault) }}" class="space-y-3">@csrf
                            <x-ui.field label="Operator" name="operator_id" required>
                                <x-ui.select name="operator_id" :selected="old('operator_id', $fault->assigned_to)" placeholder="Choose an operator" required
                                    :options="$operators->mapWithKeys(fn ($o) => [$o->id => $o->name.' ('.$o->user_code.')'])->all()" />
                            </x-ui.field>
                            <x-ui.button type="submit" icon="users" class="w-full">{{ $fault->assigned_to ? 'Reassign' : 'Assign' }}</x-ui.button>
                        </form>
                    @endif
                </x-ui.card>
            @endif

            @if (in_array('resolve', $actions, true))
                <x-ui.card title="Mark as resolved" subtitle="Say what you did; the company (and the reporter) will see it.">
                    <form method="POST" action="{{ route('faults.resolve', $fault) }}" class="space-y-3">@csrf
                        <x-ui.field label="Resolution notes" name="resolution_notes" required>
                            <x-ui.textarea name="resolution_notes" rows="3" maxlength="1000" required placeholder="e.g. Cleared the jam in A3, test vend OK.">{{ old('resolution_notes') }}</x-ui.textarea>
                        </x-ui.field>
                        <x-ui.button type="submit" icon="check" class="w-full">Resolve</x-ui.button>
                    </form>
                </x-ui.card>
            @endif

            @if (in_array('close', $actions, true))
                <x-ui.card title="Close the fault" subtitle="Checked that it works? Closing ends the workflow.">
                    <form method="POST" action="{{ route('faults.close', $fault) }}">@csrf
                        <x-ui.button type="submit" icon="check-circle" class="w-full">Close fault</x-ui.button>
                    </form>
                </x-ui.card>
            @endif

            @if (in_array('escalate', $actions, true))
                <x-ui.card title="Escalate to Vendigo" subtitle="Needs a technician or spare parts? Hand it to Vendigo.">
                    <form method="POST" action="{{ route('faults.escalate', $fault) }}" class="space-y-3">@csrf
                        <x-ui.field label="Why (optional)" name="reason">
                            <x-ui.input name="reason" maxlength="500" placeholder="e.g. Coil motor burnt out" />
                        </x-ui.field>
                        <x-ui.button type="submit" variant="outline" icon="shield" class="w-full">Escalate</x-ui.button>
                    </form>
                </x-ui.card>
            @endif
        </div>
    </div>
</x-app-layout>
