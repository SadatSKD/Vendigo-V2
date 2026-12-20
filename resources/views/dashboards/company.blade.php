<x-app-layout title="Company dashboard" :crumbs="['Dashboard']">
    <x-ui.page-header eyebrow="VendPartner" :title="'Hello, '.\Illuminate\Support\Str::before(auth()->user()->name, ' ')" :subtitle="auth()->user()->ownedReplenisher?->company_name" />

    <div data-live>
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-ui.stat-tile label="My machines" :value="$stats['machines']" icon="machine" />
            <x-ui.stat-tile label="Needs restocking" :value="$stats['restock']" hint="low or empty" icon="alert" tone="warn" />
            <x-ui.stat-tile label="Sales today" :value="'৳'.number_format($stats['today'])" :hint="$stats['todayUnits'].' units'" icon="trending" tone="ok" />
            <x-ui.stat-tile label="Open faults" :value="$stats['faults']" icon="wrench" tone="bad" />
        </div>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <x-ui.stat-tile label="Revenue, last 7 days" :value="'৳'.number_format($stats['week'])" icon="receipt" tone="ok" />
            <x-ui.stat-tile label="Units sold, last 7 days" :value="number_format($stats['weekUnits'])" icon="package" tone="ok" />
        </div>

        <div class="mt-6 grid gap-6 lg:grid-cols-2">
            <x-ui.card title="Needs attention" subtitle="Offline, empty or running low" :flush="true">
                @forelse ($attention as $m)
                    <a href="{{ route('company.stock.index', $m) }}" class="flex items-center justify-between gap-3 border-t border-line px-5 py-3 text-sm hover:bg-surface-2">
                        <span class="min-w-0"><b class="block truncate">{{ $m->name }}</b><span class="text-xs text-subtle">{{ $m->code }}</span></span>
                        <x-ui.badge :status="$m->operational_status" dot />
                    </a>
                @empty
                    <p class="border-t border-line px-5 py-6 text-sm text-muted">All your machines look healthy.</p>
                @endforelse
            </x-ui.card>
            <x-ui.card title="Restock work" subtitle="Open tasks for your Relay Agents" :flush="true">
                @forelse ($tasks as $t)
                    <div class="flex items-center justify-between gap-3 border-t border-line px-5 py-3 text-sm">
                        <span class="min-w-0"><b class="block truncate">{{ $t->machine->name }}</b><span class="text-xs text-subtle">{{ $t->operator?->name ?? 'Unassigned' }} · {{ $t->scheduled_for?->format('d M') }}</span></span>
                        <x-ui.badge :status="$t->status" dot />
                    </div>
                @empty
                    <p class="border-t border-line px-5 py-6 text-sm text-muted">No open restock tasks.</p>
                @endforelse
                <div class="border-t border-line px-5 py-3"><a href="{{ route('company.restock.index') }}" class="text-sm font-bold text-brand hover:underline">Open restock →</a></div>
            </x-ui.card>
        </div>
    </div>

    <x-ui.card class="mt-6" title="Network map" subtitle="Live status of every Vendigo machine. Yours are listed under My machines.">
        <x-map.preview :show-status="true" />
    </x-ui.card>
</x-app-layout>
