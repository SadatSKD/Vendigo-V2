{{-- M4-1 Slot setup · assign a product and a capacity to each slot. Live: refreshes when stock or the layout changes. --}}
<x-app-layout :title="$machine->name.' · Slots'" :crumbs="['My machines' => route('company.machines.index'), $machine->code, 'Slots']">
    <x-ui.page-header eyebrow="M4-1" :title="$machine->name" :subtitle="'Slot layout · '.$machine->code">
        <x-ui.button :href="route('company.stock.index', $machine)" variant="secondary">Stock</x-ui.button>
    </x-ui.page-header>

    @if (session('status'))<p class="mb-4 rounded-lg border border-line p-3 text-brand" role="status">{{ session('status') }}</p>@endif

    <details class="mb-6 rounded-2xl border border-line bg-surface p-4" @if ($errors->hasBag('slot_new')) open @endif>
        <summary class="cursor-pointer font-bold text-brand">+ Add a slot</summary>
        <form method="POST" action="{{ route('company.slots.store', $machine) }}" class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @csrf
            <x-ui.field label="Slot code" name="slot_code" bag="slot_new" hint="Like A1, B2" required><x-ui.input name="slot_code" :value="old('slot_code')" bag="slot_new" maxlength="4" required /></x-ui.field>
            <x-ui.field label="Product" name="product_id" bag="slot_new">
                <select name="product_id" id="product_id" class="block w-full rounded-xl border border-line bg-surface-2 px-3.5 py-2.5 text-sm">
                    <option value="">Empty</option>
                    @foreach ($products as $p)<option value="{{ $p->id }}" @selected(old('product_id') == $p->id)>{{ $p->name }} · ৳{{ number_format($p->unit_price) }}</option>@endforeach
                </select>
            </x-ui.field>
            <x-ui.field label="Capacity" name="capacity" bag="slot_new" required><x-ui.input name="capacity" type="number" min="1" max="50" :value="old('capacity', 10)" bag="slot_new" required /></x-ui.field>
            <x-ui.field label="Low-stock alert at" name="low_stock_threshold" bag="slot_new" hint="Optional"><x-ui.input name="low_stock_threshold" type="number" min="0" :value="old('low_stock_threshold')" bag="slot_new" /></x-ui.field>
            <div class="flex items-end"><x-ui.button type="submit">Add slot</x-ui.button></div>
        </form>
    </details>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($slots as $s)
            @php($bag = 'slot_'.$s->id)
            <x-ui.card>
                <div class="flex items-start justify-between"><b class="vnd-heading text-2xl">{{ $s->slot_code }}</b><span class="text-xs text-muted">{{ $s->current_qty }} / {{ $s->capacity }} in stock</span></div>
                <div class="mt-2 flex items-center gap-3">@if ($s->product)<x-ui.product-image :src="$s->product->image_url" :alt="$s->product->name" size="10" />@endif<p class="font-bold">{{ $s->product?->name ?? 'Empty' }}</p></div>
                <p class="text-sm text-muted">@if ($s->product)৳{{ number_format($s->product->unit_price) }} · {{ $s->product->category }}@else No product assigned @endif</p>
                <details class="mt-3" @if ($errors->hasBag($bag)) open @endif>
                    <summary class="cursor-pointer text-sm font-bold text-brand">Edit slot</summary>
                    <form method="POST" action="{{ route('company.slots.update', [$machine, $s]) }}" class="mt-3 space-y-3">
                        @csrf @method('PATCH')
                        <x-ui.field label="Product" name="product_id" :bag="$bag">
                            <select name="product_id" id="product_id-{{ $s->id }}" class="block w-full rounded-xl border border-line bg-surface-2 px-3.5 py-2.5 text-sm">
                                <option value="">Empty</option>
                                @foreach ($products as $p)<option value="{{ $p->id }}" @selected((string) ($errors->hasBag($bag) ? old('product_id') : $s->product_id) === (string) $p->id)>{{ $p->name }} · ৳{{ number_format($p->unit_price) }}</option>@endforeach
                                {{-- a hidden product keeps showing while units remain, so the form does not silently clear it --}}
                                @if ($s->product && ! $s->product->is_active)<option value="{{ $s->product_id }}" selected>{{ $s->product->name }} (hidden)</option>@endif
                            </select>
                        </x-ui.field>
                        <x-ui.field label="Capacity" name="capacity" :bag="$bag"><x-ui.input name="capacity" :id="'capacity-'.$s->id" type="number" min="1" max="50" :value="$errors->hasBag($bag) ? old('capacity') : $s->capacity" :bag="$bag" required /></x-ui.field>
                        <x-ui.field label="Low-stock alert at" name="low_stock_threshold" :bag="$bag"><x-ui.input name="low_stock_threshold" :id="'threshold-'.$s->id" type="number" min="0" :value="$errors->hasBag($bag) ? old('low_stock_threshold') : $s->low_stock_threshold" :bag="$bag" /></x-ui.field>
                        <x-ui.button type="submit">Save {{ $s->slot_code }}</x-ui.button>
                    </form>
                </details>
            </x-ui.card>
        @endforeach
    </div>
</x-app-layout>
