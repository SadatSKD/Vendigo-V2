{{-- Placeholder company home. Replaced by the real dashboard in S5/S7. --}}
<x-app-layout title="Company dashboard" :crumbs="['Dashboard']">
    <x-ui.page-header eyebrow="Replenisher" :title="'Hello, '.\Illuminate\Support\Str::before(auth()->user()->name, ' ')" :subtitle="auth()->user()->ownedReplenisher?->company_name" />

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat-tile label="My machines" value="—" icon="machine" />
        <x-ui.stat-tile label="Needs restocking" value="—" icon="alert" tone="warn" />
        <x-ui.stat-tile label="Sales today" value="—" icon="trending" tone="ok" />
        <x-ui.stat-tile label="Open faults" value="—" icon="wrench" tone="bad" />
    </div>

    <x-ui.card class="mt-6" title="Network map" subtitle="Live status. A My machines filter comes with M1-1.">
        <x-map.preview :show-status="true" />
    </x-ui.card>
</x-app-layout>
