{{-- M4-1 Slot setup · Member 4 · Sadman. Read-only layout built by the skeleton; add product assignment and capacity edits. --}}
<x-app-layout :title="$machine->name.' · Slots'" :crumbs="['My machines' => route('company.machines.index'), $machine->code, 'Slots']">
    <x-ui.page-header eyebrow="M4-1" :title="$machine->name" :subtitle="'Slot layout · '.$machine->code">
        <x-ui.button :href="route('company.stock.index', $machine)" variant="secondary">Stock</x-ui.button>
    </x-ui.page-header>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($slots as $s)
            <x-ui.card>
                <div class="flex items-start justify-between"><b class="vnd-heading text-2xl">{{ $s->slot_code }}</b><span class="text-xs text-muted">cap. {{ $s->capacity }}</span></div>
                <div class="mt-2 flex items-center gap-3">@if ($s->product)<x-ui.product-image :src="$s->product->image_url" :alt="$s->product->name" size="10" />@endif<p class="font-bold">{{ $s->product?->name ?? 'Empty' }}</p></div>
                <p class="text-sm text-muted">@if ($s->product)৳{{ number_format($s->product->unit_price) }} · {{ $s->product->category }}@else No product assigned @endif</p>
            </x-ui.card>
        @endforeach
    </div>
</x-app-layout>
