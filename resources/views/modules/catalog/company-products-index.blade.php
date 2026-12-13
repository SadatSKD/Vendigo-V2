{{-- M4-1 Products · Member 4 · Sadman. Read-only list built by the skeleton; add create / edit / hide. --}}
<x-app-layout title="Products" :crumbs="['Products']">
    <x-ui.page-header eyebrow="M4-1" title="Products" subtitle="What your company sells through Vendigo machines." />

    @if ($products->isEmpty())
        <x-ui.empty-state icon="package" title="No products yet" message="Add your first product to start filling slots." />
    @else
        <x-ui.table>
            <x-slot:head><tr><th>Product</th><th>Category</th><th>SKU</th><th class="text-right">Price</th><th class="text-right">In slots</th><th class="text-right">Sold, 30 days</th><th>Status</th></tr></x-slot:head>
            @foreach ($products as $p)
                <tr>
                    <td data-label="Product"><span class="flex items-center gap-3"><x-ui.product-image :src="$p->image_url" :alt="$p->name" size="10" /><b>{{ $p->name }}</b></span></td>
                    <td data-label="Category">{{ $p->category ?? '—' }}</td>
                    <td data-label="SKU" class="text-sm text-muted">{{ $p->sku }}</td>
                    <td data-label="Price" class="text-right font-bold">৳{{ number_format($p->unit_price) }}</td>
                    <td data-label="In slots" class="text-right">{{ $p->slots_count }}</td>
                    <td data-label="Sold, 30 days" class="text-right">{{ number_format($p->units_30d ?? 0) }}</td>
                    <td data-label="Status"><x-ui.badge :color="$p->is_active ? 'green' : 'gray'" :label="$p->is_active ? 'Active' : 'Hidden'" dot /></td>
                </tr>
            @endforeach
        </x-ui.table>
    @endif
</x-app-layout>
