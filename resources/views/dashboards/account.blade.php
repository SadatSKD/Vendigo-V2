{{-- Placeholder user home. Replaced by "My applications / faults" in M2 / S5. --}}
<x-app-layout title="My account" :crumbs="['Dashboard']">
    <x-ui.page-header eyebrow="Welcome" :title="'Hello, '.\Illuminate\Support\Str::before(auth()->user()->name, ' ')" subtitle="Find machines, report problems, or apply to run one." />

    <div class="grid grid-cols-2 gap-4">
        <x-ui.stat-tile label="My applications" value="—" icon="inbox" />
        <x-ui.stat-tile label="My fault reports" value="—" icon="alert" tone="warn" />
    </div>

    <x-ui.card class="mt-6" title="Find a machine" subtitle="Hover a pin for products and prices. Click to open it.">
        <x-map.preview />
    </x-ui.card>
</x-app-layout>
