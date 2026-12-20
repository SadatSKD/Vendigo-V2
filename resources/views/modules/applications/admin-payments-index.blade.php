{{-- M2-1 Payments · Member 2 · Mehbub. Read-only list built by the skeleton; add receipts, refunds and the gateway callbacks. --}}
<x-app-layout title="Payments" :crumbs="['Payments']">
    <x-ui.page-header eyebrow="M2-1" title="Payments" subtitle="Application and renewal fees paid by companies." />

    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-ui.stat-tile label="Collected" :value="'৳'.number_format($totals['paid']->total ?? 0)" :hint="($totals['paid']->n ?? 0).' payments'" icon="card" tone="ok" />
        <x-ui.stat-tile label="Pending" :value="'৳'.number_format($totals['pending']->total ?? 0)" :hint="($totals['pending']->n ?? 0).' payments'" icon="clock" tone="warn" />
        <x-ui.stat-tile label="Failed" :value="$totals['failed']->n ?? 0" icon="alert" tone="bad" />
        <x-ui.stat-tile label="Cancelled" :value="$totals['cancelled']->n ?? 0" icon="info" tone="muted" />
    </div>

    <x-ui.filter-bar>
        <x-ui.select name="status" :options="$statusOptions" :selected="request('status')" placeholder="Any status" />
        <x-ui.select name="kind" :options="$kindOptions" :selected="request('kind')" placeholder="Any fee type" />
    </x-ui.filter-bar>

    @if ($payments->isEmpty())
        <x-ui.empty-state icon="card" title="No payments match" message="Try different filters." />
    @else
        <x-ui.table>
            <x-slot:head><tr><th>Transaction</th><th>Company</th><th>Machine</th><th>Fee</th><th class="text-right">Amount</th><th>Method</th><th>Status</th><th>Date</th></tr></x-slot:head>
            @foreach ($payments as $p)
                <tr>
                    <td data-label="Transaction"><b class="text-sm">{{ $p->tran_id }}</b>@if ($p->receipt_no)<p class="text-xs text-subtle">{{ $p->receipt_no }}</p>@endif</td>
                    <td data-label="Company">{{ $p->replenisher?->brand ?: $p->replenisher?->company_name }}<p class="text-xs text-subtle">{{ $p->payer?->name }}</p></td>
                    <td data-label="Machine">{{ $p->payable?->machine?->name ?? '—' }}</td>
                    <td data-label="Fee"><x-ui.badge :status="$p->kind" /></td>
                    <td data-label="Amount" class="text-right font-bold">৳{{ number_format($p->amount) }}</td>
                    <td data-label="Method" class="text-sm uppercase text-muted">{{ $p->method }}</td>
                    <td data-label="Status"><x-ui.badge :status="$p->status" dot /></td>
                    <td data-label="Date" class="text-sm text-muted">{{ ($p->paid_at ?? $p->created_at)->format('d M Y') }}</td>
                </tr>
            @endforeach
        </x-ui.table>
        <div class="mt-4">{{ $payments->links() }}</div>
    @endif
</x-app-layout>
