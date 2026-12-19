{{-- M4-1 Products · create, edit, price, hide. Live: the page refreshes itself when the catalog changes. --}}
<x-app-layout title="Products" :crumbs="['Products']">
    <x-ui.page-header eyebrow="M4-1" title="Products" subtitle="What your company sells through Vendigo machines. Changes reach the finder, the map and the machines straight away." />

    @if (session('status'))<p class="mb-4 rounded-lg border border-line p-3 text-brand" role="status">{{ session('status') }}</p>@endif

    @can('create', \App\Models\Product::class)
        <details class="mb-6 rounded-2xl border border-line bg-surface p-4" @if ($errors->hasBag('product_new')) open @endif>
            <summary class="cursor-pointer font-bold text-brand">+ New product</summary>
            <form method="POST" action="{{ route('company.products.store') }}" enctype="multipart/form-data" class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @csrf
                <x-ui.field label="Photo" name="image" bag="product_new" hint="JPG, PNG or WebP, up to 3 MB. Stored on Cloudinary."><input type="file" name="image" id="image" accept="image/jpeg,image/png,image/webp" class="block w-full rounded-xl border border-line bg-surface-2 px-3 py-2 text-sm"></x-ui.field>
                <x-ui.field label="Name" name="name" bag="product_new" required><x-ui.input name="name" :value="old('name')" bag="product_new" required /></x-ui.field>
                <x-ui.field label="Brand" name="brand" bag="product_new"><x-ui.input name="brand" :value="old('brand')" bag="product_new" /></x-ui.field>
                <x-ui.field label="Category" name="category" bag="product_new"><x-ui.input name="category" :value="old('category')" bag="product_new" placeholder="Drink, Snack, ..." /></x-ui.field>
                <x-ui.field label="SKU" name="sku" bag="product_new" hint="Optional. Must be unique in your company."><x-ui.input name="sku" :value="old('sku')" bag="product_new" /></x-ui.field>
                <x-ui.field label="Unit price (৳)" name="unit_price" bag="product_new" required><x-ui.input name="unit_price" type="number" step="0.01" min="0" :value="old('unit_price')" bag="product_new" required /></x-ui.field>
                <div class="flex items-end"><x-ui.button type="submit">Add product</x-ui.button></div>
            </form>
        </details>
    @endcan

    @if ($products->isEmpty())
        <x-ui.empty-state icon="package" title="No products yet" message="Add your first product to start filling slots." />
    @else
        <x-ui.table>
            <x-slot:head><tr><th>Product</th><th>Category</th><th>SKU</th><th class="text-right">Price</th><th class="text-right">In slots</th><th class="text-right">Units in stock</th><th class="text-right">Sold, 30 days</th><th>Status</th><th></th></tr></x-slot:head>
            @foreach ($products as $p)
                @php($bag = 'product_'.$p->id)
                <tr>
                    <td data-label="Product"><span class="flex items-center gap-3"><x-ui.product-image :src="$p->image_url" :alt="$p->name" size="10" /><b>{{ $p->name }}</b></span></td>
                    <td data-label="Category">{{ $p->category ?? '—' }}</td>
                    <td data-label="SKU" class="text-sm text-muted">{{ $p->sku }}</td>
                    <td data-label="Price" class="text-right font-bold">৳{{ number_format($p->unit_price, 2) }}</td>
                    <td data-label="In slots" class="text-right">{{ $p->slots_count }}</td>
                    <td data-label="Units in stock" class="text-right">{{ number_format($p->units_in_stock ?? 0) }}</td>
                    <td data-label="Sold, 30 days" class="text-right">{{ number_format($p->units_30d ?? 0) }}</td>
                    <td data-label="Status"><x-ui.badge :color="$p->is_active ? 'green' : 'gray'" :label="$p->is_active ? 'Active' : 'Discontinued'" dot /></td>
                    <td data-label="">@can('update', $p)<button type="button" class="rounded-lg border border-line px-3 py-1.5 text-xs font-bold text-brand hover:border-brand" onclick="const d=document.getElementById('edit-{{ $p->id }}'); d.open=true; d.scrollIntoView({block:'center', behavior:'smooth'})">Edit</button>@endcan</td>
                </tr>
                @can('update', $p)
                    <tr>
                        <td colspan="9">
                            <details id="edit-{{ $p->id }}" @if ($errors->hasBag($bag)) open @endif>
                                <summary class="cursor-pointer text-sm font-bold text-brand">Edit {{ $p->name }}</summary>
                                <p class="mt-2 text-xs text-muted">New packaging? Upload the new photo. Price rising? Change the price. No longer produced? Mark it Discontinued.</p>
                                <form method="POST" action="{{ route('company.products.update', $p) }}" enctype="multipart/form-data" class="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                    @csrf @method('PATCH')
                                    <x-ui.field label="Photo" name="image" :bag="$bag" hint="Choose a file to replace the current photo."><input type="file" name="image" id="image-{{ $p->id }}" accept="image/jpeg,image/png,image/webp" class="block w-full rounded-xl border border-line bg-surface-2 px-3 py-2 text-sm"></x-ui.field>
                                    <x-ui.field label="Name" name="name" :bag="$bag" required><x-ui.input name="name" :id="'name-'.$p->id" :value="$errors->hasBag($bag) ? old('name') : $p->name" :bag="$bag" required /></x-ui.field>
                                    <x-ui.field label="Brand" name="brand" :bag="$bag"><x-ui.input name="brand" :id="'brand-'.$p->id" :value="$errors->hasBag($bag) ? old('brand') : $p->brand" :bag="$bag" /></x-ui.field>
                                    <x-ui.field label="Category" name="category" :bag="$bag"><x-ui.input name="category" :id="'category-'.$p->id" :value="$errors->hasBag($bag) ? old('category') : $p->category" :bag="$bag" /></x-ui.field>
                                    <x-ui.field label="SKU" name="sku" :bag="$bag"><x-ui.input name="sku" :id="'sku-'.$p->id" :value="$errors->hasBag($bag) ? old('sku') : $p->sku" :bag="$bag" /></x-ui.field>
                                    <x-ui.field label="Unit price (৳)" name="unit_price" :bag="$bag" required><x-ui.input name="unit_price" :id="'price-'.$p->id" type="number" step="0.01" min="0" :value="$errors->hasBag($bag) ? old('unit_price') : $p->unit_price" :bag="$bag" required /></x-ui.field>
                                    <div class="space-y-2">
                                        <input type="hidden" name="is_active" value="0">
                                        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked($errors->hasBag($bag) ? old('is_active', $p->is_active) : $p->is_active)> Active (still produced and sold). Untick if discontinued.</label>
                                        <label class="flex items-center gap-2 text-sm text-muted"><input type="checkbox" name="confirm_hide" value="1"> Discontinue anyway if units are still in machines</label>
                                        <x-ui.error :messages="$errors->getBag($bag)->get('is_active')" />
                                    </div>
                                    <div class="flex items-end"><x-ui.button type="submit">Save {{ $p->name }}</x-ui.button></div>
                                </form>
                            </details>
                        </td>
                    </tr>
                @endcan
            @endforeach
        </x-ui.table>
    @endif
</x-app-layout>
