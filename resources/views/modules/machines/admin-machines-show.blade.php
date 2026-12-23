{{--
    M1-1 Machine page (admin) · Member 1 · Eeshan.
    Left column is a live region (status, stock, allocation refresh on their own); the map and the
    token box sit outside it, so a live refresh never hides a token that is shown only once.
--}}
@php
    use App\Enums\AllocationStatus;
    use App\Enums\MachineLifecycle;
    $life = $machine->lifecycle;
    $alloc = $machine->currentAllocation;
    $fill = $machine->stock_capacity ? round($machine->stock_qty / $machine->stock_capacity * 100) : null;
@endphp
<x-app-layout :title="$machine->code.' · '.$machine->name" :crumbs="['Machines' => route('admin.machines.index'), $machine->code]">
    <x-ui.page-header :eyebrow="'M1-1 · '.$machine->code" :title="$machine->name" :subtitle="$machine->address">
        @if ($life !== MachineLifecycle::Retired)
            <x-ui.button :href="route('admin.machines.edit', $machine)" variant="secondary" icon="pencil">Edit</x-ui.button>
            <x-ui.button :href="route('admin.faults.qr', ['machine' => $machine->code])" variant="secondary" icon="qr" target="_blank">QR code</x-ui.button>
            <x-ui.button :href="route('faults.create', ['machine' => $machine->code])" variant="secondary" icon="alert">Report fault</x-ui.button>
        @endif
    </x-ui.page-header>

    @if ($errors->has('machine'))
        <x-ui.alert type="error" class="mb-6">{{ $errors->first('machine') }}</x-ui.alert>
    @endif

    <div class="grid gap-6 lg:grid-cols-5">
        {{-- Live: refreshed when the machine, its stock or its status changes --}}
        <div class="space-y-6 lg:col-span-3" data-live>
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                <div class="rounded-2xl border border-line bg-surface p-4">
                    <p class="vnd-eyebrow">Lifecycle</p>
                    <div class="mt-2"><x-ui.badge :status="$life" /></div>
                </div>
                <div class="rounded-2xl border border-line bg-surface p-4">
                    <p class="vnd-eyebrow">Status</p>
                    <div class="mt-2">@if ($machine->operational_status)<x-ui.badge :status="$machine->operational_status" dot />@else<span class="text-sm text-subtle">Not selling</span>@endif</div>
                </div>
                <div class="rounded-2xl border border-line bg-surface p-4">
                    <p class="vnd-eyebrow">Stock</p>
                    @if ($fill !== null)
                        <p class="vnd-num mt-1 text-lg font-bold">{{ $machine->stock_qty }}<span class="text-sm text-muted">/{{ $machine->stock_capacity }}</span></p>
                        <x-ui.progress :value="$machine->stock_qty" :max="$machine->stock_capacity" :low="round($machine->stock_capacity * 0.3)" />
                    @else
                        <p class="mt-2 text-sm text-subtle">No slots yet</p>
                    @endif
                </div>
                <div class="rounded-2xl border border-line bg-surface p-4">
                    <p class="vnd-eyebrow">Last report</p>
                    <p class="mt-2 text-sm font-semibold">{{ $machine->last_reported_at?->diffForHumans() ?? 'Never' }}</p>
                </div>
            </div>

            <x-ui.card title="Details">
                <dl class="grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                    <div><dt class="vnd-eyebrow">Code</dt><dd class="mt-1 font-mono font-bold">{{ $machine->code }}</dd></div>
                    <div><dt class="vnd-eyebrow">Model</dt><dd class="mt-1">{{ $machine->model ?: '—' }}</dd></div>
                    <div class="sm:col-span-2"><dt class="vnd-eyebrow">Address</dt><dd class="mt-1">{{ $machine->address ?: '—' }}</dd></div>
                    <div><dt class="vnd-eyebrow">Contact</dt><dd class="mt-1">{{ $machine->contact_name ?: '—' }}@if ($machine->contact_phone)<span class="block text-muted">{{ $machine->contact_phone }}</span>@endif</dd></div>
                    <div><dt class="vnd-eyebrow">Coordinates</dt><dd class="vnd-num mt-1">{{ $machine->lat !== null ? number_format($machine->lat, 6).', '.number_format($machine->lng, 6) : '—' }}</dd></div>
                    <div><dt class="vnd-eyebrow">Operated by</dt><dd class="mt-1 font-semibold">{{ $machine->distributor?->company_name ?? 'Vendigo pool' }}</dd></div>
                    <div><dt class="vnd-eyebrow">Operator on site</dt><dd class="mt-1">{{ $machine->assignedOperator ? $machine->assignedOperator->name.' ('.$machine->assignedOperator->user_code.')' : '—' }}</dd></div>
                </dl>
            </x-ui.card>

            <x-ui.card title="Allocation" subtitle="Which company holds the right to run this machine.">
                @if ($life === MachineLifecycle::Available)
                    <form method="POST" action="{{ route('admin.machines.allocate', $machine) }}" class="space-y-4">
                        @csrf
                        <p class="text-sm text-muted">This machine is in the Vendigo pool. Give it to a company directly (outside the application flow).</p>
                        <x-ui.field label="Company" name="distributor_id" required>
                            <x-ui.select name="distributor_id" :options="$companyOptions" :selected="old('distributor_id')" placeholder="Choose an approved company" required />
                        </x-ui.field>
                        <label class="flex items-start gap-3 rounded-xl border border-line bg-canvas p-3 text-sm">
                            <input type="checkbox" name="fee_waived" value="1" @checked(old('fee_waived')) class="mt-0.5 rounded border-line bg-surface text-brand focus:ring-brand">
                            <span><b>Waive the fee</b><span class="block text-xs text-muted">The machine starts selling at once. Otherwise it stays Reserved until the fee is paid.</span></span>
                        </label>
                        <x-ui.button type="submit" icon="building">Allocate machine</x-ui.button>
                    </form>
                @elseif ($alloc)
                    <dl class="grid gap-4 text-sm sm:grid-cols-3">
                        <div><dt class="vnd-eyebrow">Company</dt><dd class="mt-1 font-semibold">{{ $alloc->distributor?->company_name ?? $machine->distributor?->company_name }}</dd></div>
                        <div><dt class="vnd-eyebrow">Status</dt><dd class="mt-1"><x-ui.badge :status="$alloc->status" dot /></dd></div>
                        <div><dt class="vnd-eyebrow">Valid until</dt><dd class="mt-1">{{ $alloc->valid_until?->format('d M Y') ?? 'Starts when paid' }}@if ($alloc->fee_waived)<span class="block text-xs text-muted">Fee waived</span>@endif</dd></div>
                    </dl>
                    @if ($life === MachineLifecycle::Reserved && $alloc->status === AllocationStatus::PendingPayment && ! $alloc->application_id)
                        <div class="mt-4 flex flex-wrap items-center gap-3 border-t border-line pt-4">
                            <p class="flex-1 text-xs text-muted">Not paid yet. Release it if the company no longer wants it.</p>
                            <x-ui.button size="sm" variant="outline" x-on:click.prevent="$dispatch('open-modal', 'release-{{ $machine->id }}')">Release to pool</x-ui.button>
                        </div>
                    @endif
                @else
                    <p class="text-sm text-muted">No allocation on record.</p>
                @endif

                @if ($allocations->count() > 1)
                    <details class="mt-4 border-t border-line pt-3 text-sm">
                        <summary class="cursor-pointer text-xs font-bold uppercase tracking-wide text-subtle">Earlier allocations</summary>
                        <ul class="mt-2 space-y-1.5">
                            @foreach ($allocations->skip(1) as $a)
                                <li class="flex justify-between gap-3"><span>{{ $a->distributor?->company_name }}</span><span class="text-muted">{{ $a->status->label() }} · {{ $a->created_at->format('d M Y') }}</span></li>
                            @endforeach
                        </ul>
                    </details>
                @endif
            </x-ui.card>
        </div>

        {{-- Not live: the map updates itself and the token is shown only once --}}
        <div class="space-y-6 lg:col-span-2">
            <x-ui.card title="On the map" :subtitle="$life === MachineLifecycle::Retired ? 'Retired machines are hidden from the public map.' : 'Exactly where the pin is saved.'">
                <x-map.location-picker :lat="$machine->lat" :lng="$machine->lng" readonly height="16rem" />
            </x-ui.card>

            @if ($life !== MachineLifecycle::Retired)
                <x-ui.card title="Machine API token" subtitle="The machine sends it as the X-Machine-Token header to report stock and heartbeats.">
                    @if ($token)
                        <div x-data="{ copied: false }" class="space-y-2">
                            <x-ui.alert type="warning">Copy it now. It is shown only once; we keep only a hash.</x-ui.alert>
                            <div class="flex gap-2">
                                <input type="text" readonly value="{{ $token }}" x-ref="token" x-on:focus="$el.select()" aria-label="New API token"
                                       class="block w-full min-w-0 rounded-xl border border-line bg-canvas px-3 py-2 font-mono text-xs text-brand">
                                <x-ui.button type="button" size="sm" variant="secondary" x-on:click="navigator.clipboard?.writeText($refs.token.value); copied = true">
                                    <span x-text="copied ? 'Copied' : 'Copy'">Copy</span>
                                </x-ui.button>
                            </div>
                        </div>
                    @else
                        <p class="text-sm text-muted">{{ $machine->api_token_hash ? 'A token is set. Make a new one if it was lost or leaked; the old one stops working.' : 'No token yet.' }}</p>
                    @endif
                    <x-ui.button size="sm" variant="secondary" icon="refresh" class="mt-4" x-on:click.prevent="$dispatch('open-modal', 'token-{{ $machine->id }}')">
                        {{ $machine->api_token_hash ? 'Regenerate token' : 'Create token' }}
                    </x-ui.button>
                </x-ui.card>
            @endif

            <x-ui.card title="{{ $life === MachineLifecycle::Retired ? 'Retired' : 'Retire machine' }}">
                @if ($life === MachineLifecycle::Retired)
                    <p class="text-sm text-muted">This machine is out of service and hidden from the map. Put it back in the pool if it returns.</p>
                    <form method="POST" action="{{ route('admin.machines.restore', $machine) }}" class="mt-4">@csrf
                        <x-ui.button type="submit" size="sm" icon="refresh">Return to pool</x-ui.button>
                    </form>
                @elseif (in_array($life, [MachineLifecycle::Available, MachineLifecycle::Suspended], true))
                    <p class="text-sm text-muted">Takes the machine off the map for good{{ $life === MachineLifecycle::Suspended ? ' and ends the company\'s allocation' : '' }}. Its history is kept.</p>
                    <x-ui.button size="sm" variant="danger" icon="trash" class="mt-4" x-on:click.prevent="$dispatch('open-modal', 'retire-{{ $machine->id }}')">Retire</x-ui.button>
                @else
                    <p class="text-sm text-muted">A {{ strtolower($life->label()) }} machine cannot be retired. Suspend it (Allocations) or release it first.</p>
                @endif
            </x-ui.card>
        </div>
    </div>

    <x-ui.confirm-dialog name="retire-{{ $machine->id }}" :action="route('admin.machines.retire', $machine)"
        title="Retire {{ $machine->code }}?" message="It disappears from the public map and stops accepting reports." confirm="Retire" />
    <x-ui.confirm-dialog name="token-{{ $machine->id }}" :action="route('admin.machines.token', $machine)" variant="primary"
        title="New API token?" message="The machine must be updated with the new token. The current token stops working immediately." confirm="Create token" />
    <x-ui.confirm-dialog name="release-{{ $machine->id }}" :action="route('admin.machines.release', $machine)"
        title="Release {{ $machine->code }}?" message="The unpaid allocation ends and the machine returns to the Vendigo pool." confirm="Release" />
</x-app-layout>
