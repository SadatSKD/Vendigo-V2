{{-- M2-1 Payments (company) · Member 2 · Mehbub. List built by the skeleton; add Pay now and receipts. --}}
<x-app-layout title="Payments" :crumbs="['Payments']">
    <x-ui.page-header eyebrow="M2-1" title="Payments" subtitle="Fees you have paid or still owe to Vendigo." />

    @if ($payments->isEmpty())
        <x-ui.empty-state icon="card" title="No payments yet" message="Application and renewal fees will show here." />
    @else
        <x-ui.table>
            <x-slot:head><tr><th>Transaction</th><th>Fee</th><th class="text-right">Amount</th><th>Method</th><th>Status</th><th>Date</th></tr></x-slot:head>
            @foreach ($payments as $p)
                <tr>
                    <td data-label="Transaction"><b class="text-sm">{{ $p->tran_id }}</b>@if ($p->receipt_no)<p class="text-xs text-subtle">{{ $p->receipt_no }}</p>@endif</td>
                    <td data-label="Fee"><x-ui.badge :status="$p->kind" /></td>
                    <td data-label="Amount" class="text-right font-bold">৳{{ number_format($p->amount) }}</td>
                    <td data-label="Method" class="text-sm uppercase text-muted">{{ $p->method }}</td>
                    <td data-label="Status"><x-ui.badge :status="$p->status" dot /></td>
                    <td data-label="Date" class="text-sm text-muted">{{ ($p->paid_at ?? $p->created_at)->format('d M Y') }}</td>
                </tr>
            @endforeach
        </x-ui.table>
    @endif
</x-app-layout>
