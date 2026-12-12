{{-- Placeholder operator home (mobile-first). Replaced by the restock task page in M3-3. --}}
<x-app-layout title="Today" :crumbs="['Today']">
    <x-ui.page-header eyebrow="Operator" :title="'Hello, '.\Illuminate\Support\Str::before(auth()->user()->name, ' ')" :subtitle="auth()->user()->replenisher?->company_name" />

    <div class="grid grid-cols-2 gap-4">
        <x-ui.stat-tile label="Open tasks" value="—" icon="truck" tone="warn" />
        <x-ui.stat-tile label="Assigned machines" value="—" icon="machine" />
    </div>

    <x-ui.card class="mt-6" title="Restock tasks">
        <x-ui.empty-state icon="truck" title="No tasks right now" message="When your company presses Notice, the task shows up here." />
    </x-ui.card>
</x-app-layout>
