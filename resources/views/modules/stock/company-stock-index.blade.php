{{-- M1-2 Stock · Member 1 · Eeshan. Read-only levels built by the skeleton; add manual entry (StockService::set) and the API key page. --}}
<x-app-layout :title="$machine->name.' · Stock'" :crumbs="['My machines' => route('company.machines.index'), $machine->code, 'Stock']">
    <x-ui.page-header eyebrow="M1-2" :title="$machine->name" :subtitle="$machine->code.' · '.$machine->address">
        <x-ui.badge :status="$machine->operational_status" dot />
        <x-ui.button :href="route('company.slots.index', $machine)" variant="secondary">Slots</x-ui.button>
    </x-ui.page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <x-ui.table>
                <x-slot:head><tr><th>Slot</th><th>Product</th><th>Level</th><th class="text-right">Qty</th></tr></x-slot:head>
                @foreach ($slots as $s)
                    <tr>
                        <td data-label="Slot" class="font-bold">{{ $s->slot_code }}</td>
                        <td data-label="Product">{{ $s->product?->name ?? 'Empty slot' }}</td>
                        <td data-label="Level" class="min-w-32"><x-ui.progress :value="$s->current_qty" :max="$s->capacity" :low="$threshold" /></td>
                        <td data-label="Qty" class="text-right"><b @class(['text-bad' => $s->current_qty === 0, 'text-warn' => $s->current_qty > 0 && $s->current_qty <= $threshold])>{{ $s->current_qty }}</b><span class="text-muted">/{{ $s->capacity }}</span></td>
                    </tr>
                @endforeach
            </x-ui.table>
        </div>
        <x-ui.card title="Recent stock changes" :flush="true">
            @forelse ($entries as $e)
                <div class="flex items-center justify-between gap-3 border-t border-line px-5 py-3 text-sm">
                    <span><b>{{ $e->slot?->slot_code }}</b> {{ $e->qty_before }} → {{ $e->qty_after }}<span class="block text-xs text-subtle">{{ $e->source instanceof \BackedEnum ? $e->source->label() : $e->source }}@if ($e->recorder) · {{ $e->recorder->name }}@endif</span></span>
                    <span class="shrink-0 text-xs text-muted">{{ $e->recorded_at->diffForHumans() }}</span>
                </div>
            @empty
                <p class="border-t border-line px-5 py-6 text-sm text-muted">No stock changes recorded yet.</p>
            @endforelse
        </x-ui.card>
    </div>
</x-app-layout>
