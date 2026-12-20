{{-- M1-4 Companies · Member 1 · Eeshan. List built by the skeleton; add company detail, operators and suspend/reinstate. --}}
<x-app-layout title="Companies" :crumbs="['Companies']">
    <x-ui.page-header eyebrow="M1-4" title="Companies" subtitle="Suppliers that lease machines from Vendigo." />

    <x-ui.filter-bar>
        <x-ui.input name="q" :value="request('q')" placeholder="Search company or brand" icon="search" />
        <x-ui.select name="status" :options="$statusOptions" :selected="request('status')" placeholder="Any status" />
    </x-ui.filter-bar>

    @if ($companies->isEmpty())
        <x-ui.empty-state icon="building" title="No companies match" message="Try a different search or clear the filters." />
    @else
        <x-ui.table>
            <x-slot:head><tr><th>Company</th><th>Owner</th><th>Status</th><th class="text-right">Machines</th><th class="text-right">Relay Agents</th><th class="text-right">Sales, 30 days</th><th>Joined</th><th>Decision</th></tr></x-slot:head>
            @foreach ($companies as $c)
                <tr>
                    <td data-label="Company"><span class="flex items-center gap-3"><x-ui.product-image :src="$c->logo_url" :alt="$c->brand" size="10" /><span><b>{{ $c->company_name }}</b><p class="text-xs text-subtle">{{ $c->brand }} · TL {{ $c->trade_license_no }}</p></span></span></td>
                    <td data-label="Owner">{{ $c->owner?->name }}<p class="text-xs text-subtle">{{ $c->owner?->email }}</p></td>
                    <td data-label="Status"><x-ui.badge :status="$c->status" dot /></td>
                    <td data-label="Machines" class="text-right">{{ $c->machines_count }}</td>
                    <td data-label="Relay Agents" class="text-right">{{ $c->operators_count }}</td>
                    <td data-label="Sales, 30 days" class="text-right font-bold">৳{{ number_format($revenue[$c->id] ?? 0) }}</td>
                    <td data-label="Joined" class="text-sm text-muted">{{ $c->created_at->format('d M Y') }}</td>
                    <td data-label="Decision" class="min-w-56">@include('modules.applications.partials.company-actions', ['company' => $c])</td>
                </tr>
            @endforeach
        </x-ui.table>
    @endif
</x-app-layout>
