<x-app-layout :title="$machine->name.' · Stock'" :crumbs="['Stock management', $machine->code]">
    <x-ui.page-header :title="$machine->name" :subtitle="$machine->code.' · Stock entry and history'">
        <x-ui.button :href="route($area === 'company' ? 'company.stock.list' : $area.'.stock.index')" variant="secondary">All machines</x-ui.button>
    </x-ui.page-header>
    @if(session('status'))<p class="mb-4 rounded-lg border border-line p-3 text-brand">{{ session('status') }}</p>@endif
    @if($errors->any())<div class="mb-4 rounded-lg border border-line p-3 text-bad" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
    <div class="mb-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @forelse($slots as $slot)
            <div class="rounded-xl border border-line bg-surface p-4">
                <div class="flex justify-between gap-2"><b>{{ $slot->slot_code }} · {{ $slot->product?->name ?? 'Empty slot' }}</b><b>{{ $slot->current_qty }}/{{ $slot->capacity }}</b></div>
                <p class="my-2 text-xs text-muted">Low stock threshold: {{ $thresholds[$slot->id] }}</p>
                <x-ui.progress :value="$slot->current_qty" :max="$slot->capacity" :low="$thresholds[$slot->id]" />
                @if($slot->product_id)
                    <form method="POST" action="{{ route($area.'.stock.update', $machine) }}" class="mt-4 space-y-2">
                        @csrf
                        <input type="hidden" name="slot_code" value="{{ $slot->slot_code }}">
                        <label class="block text-sm" for="qty-{{ $slot->id }}">New total quantity</label>
                        <input id="qty-{{ $slot->id }}" class="w-full rounded-lg border border-line bg-surface p-2" type="number" name="quantity" min="0" max="{{ $slot->capacity }}" step="1" required value="{{ old('slot_code') === $slot->slot_code ? old('quantity') : $slot->current_qty }}">
                        <x-ui.button type="submit">Update stock</x-ui.button>
                    </form>
                @endif
            </div>
        @empty
            <p class="text-muted">No slots configured.</p>
        @endforelse
    </div>
    <x-ui.card title="Stock history">
        <form method="GET" class="mb-4 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
            <label class="text-sm">Slot<select class="block w-full rounded-lg border border-line bg-surface p-2" name="slot"><option value="">All slots</option>@foreach($slots as $slot)<option value="{{ $slot->slot_code }}" @selected(request('slot') === $slot->slot_code)>{{ $slot->slot_code }}</option>@endforeach</select></label>
            <label class="text-sm">Current product<input class="block w-full rounded-lg border border-line bg-surface p-2" name="product" value="{{ request('product') }}"></label>
            <label class="text-sm">Source<select class="block w-full rounded-lg border border-line bg-surface p-2" name="source"><option value="">All sources</option>@foreach(\App\Enums\StockSource::cases() as $source)<option value="{{ $source->value }}" @selected(request('source') === $source->value)>{{ $source->label() }}</option>@endforeach</select></label>
            <label class="text-sm">From<input class="block w-full rounded-lg border border-line bg-surface p-2" type="date" name="from" value="{{ request('from') }}"></label>
            <label class="text-sm">To<input class="block w-full rounded-lg border border-line bg-surface p-2" type="date" name="to" value="{{ request('to') }}"></label>
            <div class="flex items-end gap-2"><x-ui.button type="submit">Filter</x-ui.button><x-ui.button :href="route($area.'.stock.show', $machine)" variant="secondary">Clear</x-ui.button></div>
        </form>
        <x-ui.table>
            <x-slot:head><tr><th>Slot / current product</th><th>Before</th><th>After</th><th>Source</th><th>Recorded by</th><th>Time</th></tr></x-slot:head>
            @forelse($entries as $entry)
                <tr><td data-label="Slot">{{ $entry->slot?->slot_code }} · {{ $entry->slot?->product?->name ?? '—' }}</td><td data-label="Before">{{ $entry->qty_before }}</td><td data-label="After">{{ $entry->qty_after }}</td><td data-label="Source">{{ $entry->source->label() }}</td><td data-label="Recorded by">{{ $entry->recorder?->name ?? 'Machine / system' }}</td><td data-label="Time">{{ $entry->recorded_at->format('d M Y H:i:s') }}</td></tr>
            @empty
                <tr><td colspan="6">No stock records found.</td></tr>
            @endforelse
        </x-ui.table>
        <div class="mt-4">{{ $entries->links() }}</div>
    </x-ui.card>
</x-app-layout>
