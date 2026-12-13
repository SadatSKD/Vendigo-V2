{{-- M4-1 Product catalog · Member 4 · Sadman. Read-only list built by the skeleton; admin moderation comes with the company editor. --}}
<x-app-layout title="Product catalog" :crumbs="['Product catalog']">
    <x-ui.page-header eyebrow="M4-1" title="Product catalog" subtitle="Products each company stocks in its machines." />

    <x-ui.filter-bar>
        <x-ui.input name="q" :value="request('q')" placeholder="Search products" icon="search" />
        <x-ui.select name="company" :options="$companyOptions" :selected="request('company')" placeholder="Any company" />
        <x-ui.select name="category" :options="$categoryOptions" :selected="request('category')" placeholder="Any category" />
    </x-ui.filter-bar>

    @if ($products->isEmpty())
        <x-ui.empty-state icon="package" title="No products match" message="Try different filters." />
    @else
        <x-ui.table>
            <x-slot:head><tr><th>Product</th><th>Company</th><th>Category</th><th>SKU</th><th class="text-right">Price</th><th class="text-right">Sold, 30 days</th><th>Status</th></tr></x-slot:head>
            @foreach ($products as $p)
                <tr>
                    <td data-label="Product"><span class="flex items-center gap-3"><x-ui.product-image :src="$p->image_url" :alt="$p->name" size="10" /><b>{{ $p->name }}</b></span></td>
                    <td data-label="Company">{{ $p->replenisher?->brand ?: $p->replenisher?->company_name }}</td>
                    <td data-label="Category">{{ $p->category ?? '—' }}</td>
                    <td data-label="SKU" class="text-sm text-muted">{{ $p->sku }}</td>
                    <td data-label="Price" class="text-right font-bold">৳{{ number_format($p->unit_price) }}</td>
                    <td data-label="Sold, 30 days" class="text-right">{{ number_format($p->units_30d ?? 0) }}</td>
                    <td data-label="Status"><x-ui.badge :color="$p->is_active ? 'green' : 'gray'" :label="$p->is_active ? 'Active' : 'Hidden'" dot /></td>
                </tr>
            @endforeach
        </x-ui.table>
    @endif
</x-app-layout>
