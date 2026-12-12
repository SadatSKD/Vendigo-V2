{{-- Placeholder admin home. Replaced by the real dashboard in S5/S7 (owner: skeleton, then Members 1-2). --}}
<x-app-layout title="Admin dashboard" :crumbs="['Dashboard']">
    <x-ui.page-header eyebrow="Vendigo admin" :title="'Hello, '.\Illuminate\Support\Str::before(auth()->user()->name, ' ')" subtitle="Network overview: machines, companies, approvals and payments." />

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat-tile label="Machines" value="—" icon="machine" />
        <x-ui.stat-tile label="Pending approvals" value="—" icon="inbox" tone="warn" />
        <x-ui.stat-tile label="Companies" value="—" icon="building" tone="info" />
        <x-ui.stat-tile label="Open faults" value="—" icon="wrench" tone="bad" />
    </div>

    <x-ui.card class="mt-6" title="Live map" subtitle="Every Vendigo machine, updated in real time.">
        <x-map.preview :show-status="true" />
    </x-ui.card>
</x-app-layout>
