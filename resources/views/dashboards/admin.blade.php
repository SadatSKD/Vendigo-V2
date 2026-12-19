<x-app-layout title="Admin dashboard" :crumbs="['Dashboard']">
    <x-ui.page-header eyebrow="Vendigo admin" :title="'Hello, '.\Illuminate\Support\Str::before(auth()->user()->name, ' ')" subtitle="Network overview: machines, companies, approvals and payments." />

    <div data-live>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat-tile label="Machines" :value="$stats['machines']" :hint="$stats['active'].' active'" icon="machine" />
        <x-ui.stat-tile label="Pending approvals" :value="$stats['pending']" hint="companies + applications" icon="inbox" tone="warn" />
        <x-ui.stat-tile label="Companies" :value="$stats['companies']" hint="approved" icon="building" tone="info" />
        <x-ui.stat-tile label="Open faults" :value="$stats['faults']" icon="wrench" tone="bad" />
    </div>

    <div class="mt-4 grid gap-4 sm:grid-cols-2">
        <x-ui.stat-tile label="Revenue, last 7 days" :value="'৳'.number_format($stats['revenue'])" icon="receipt" tone="ok" />
        <x-ui.stat-tile label="Units sold, last 7 days" :value="number_format($stats['units'])" icon="package" tone="ok" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <x-ui.card title="Needs attention" subtitle="Offline, empty or running low" :flush="true">
            @forelse ($attention as $m)
                <a href="{{ route('finder.show', $m->code) }}" class="flex items-center justify-between gap-3 border-t border-line px-5 py-3 text-sm hover:bg-surface-2">
                    <span class="min-w-0"><b class="block truncate">{{ $m->name }}</b><span class="text-xs text-subtle">{{ $m->code }} · {{ $m->distributor?->brand ?: $m->distributor?->company_name }}</span></span>
                    <x-ui.badge :status="$m->operational_status" dot />
                </a>
            @empty
                <p class="border-t border-line px-5 py-6 text-sm text-muted">Everything looks healthy.</p>
            @endforelse
            <div class="border-t border-line px-5 py-3"><a href="{{ route('admin.status.index') }}" class="text-sm font-bold text-brand hover:underline">Open machine status →</a></div>
        </x-ui.card>

        <x-ui.card title="Recent activity" subtitle="Latest actions across the platform" :flush="true">
            @forelse ($recent as $log)
                <div class="flex items-start justify-between gap-3 border-t border-line px-5 py-3 text-sm">
                    <span class="min-w-0"><b class="block">{{ $log->action }}</b><span class="text-xs text-subtle">{{ $log->user?->name ?? 'System' }}@if ($log->distributor) · {{ $log->distributor->brand ?: $log->distributor->company_name }}@endif</span></span>
                    <span class="shrink-0 text-xs text-muted">{{ $log->created_at->diffForHumans() }}</span>
                </div>
            @empty
                <p class="border-t border-line px-5 py-6 text-sm text-muted">Nothing yet.</p>
            @endforelse
            <div class="border-t border-line px-5 py-3"><a href="{{ route('admin.audit.index') }}" class="text-sm font-bold text-brand hover:underline">Open the audit log →</a></div>
        </x-ui.card>
    </div>

    </div>

    <x-ui.card class="mt-6" title="Live map" subtitle="Every Vendigo machine, updated in real time.">
        <x-map.preview :show-status="true" />
    </x-ui.card>
</x-app-layout>
