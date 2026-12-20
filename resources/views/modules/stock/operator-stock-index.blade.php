{{-- M1-2 Stock entry (operator) · Member 1 · Eeshan. Read-only levels built by the skeleton; add the manual entry form. --}}
<x-app-layout title="Stock entry" :crumbs="['Stock entry']">
    <x-ui.page-header eyebrow="M1-2" title="Stock entry" subtitle="Current stock in the machines you look after." />

    @forelse ($machines as $m)
        <x-ui.card class="mb-6" :title="$m->name" :subtitle="$m->code">
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($m->slots as $s)
                    <div class="rounded-xl border border-line p-3">
                        <div class="flex items-center justify-between text-sm"><b>{{ $s->slot_code }}</b><span @class(['font-bold', 'text-bad' => $s->current_qty === 0, 'text-warn' => $s->current_qty > 0 && $s->current_qty <= $threshold])>{{ $s->current_qty }}/{{ $s->capacity }}</span></div>
                        <p class="mb-2 truncate text-xs text-muted">{{ $s->product?->name ?? 'Empty' }}</p>
                        <x-ui.progress :value="$s->current_qty" :max="$s->capacity" :low="$threshold" />
                    </div>
                @endforeach
            </div>
        </x-ui.card>
    @empty
        <x-ui.empty-state icon="package" title="No machines assigned" message="Your company assigns machines to you." />
    @endforelse
</x-app-layout>
