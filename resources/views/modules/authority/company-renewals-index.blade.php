{{-- M2-4 Renewals · Member 2 · Mehbub. List built by the skeleton; add the Renew button (PaymentGateway) and receipts. --}}
<x-app-layout title="Renewals" :crumbs="['Renewals']">
    <x-ui.page-header eyebrow="M2-4" title="Renewals" :subtitle="'Authority to operate each machine. Renewal fee: ৳'.number_format($renewalFee).'.'" />

    @if ($allocations->isEmpty())
        <x-ui.empty-state icon="calendar" title="No allocations" message="Machines allocated to you and their expiry dates appear here." />
    @else
        <x-ui.table>
            <x-slot:head><tr><th>Machine</th><th>Status</th><th>Started</th><th>Valid until</th><th>Notes</th></tr></x-slot:head>
            @foreach ($allocations as $a)
                @php($days = $a->valid_until ? (int) now()->startOfDay()->diffInDays($a->valid_until->startOfDay(), false) : null)
                <tr>
                    <td data-label="Machine"><b>{{ $a->machine?->name }}</b><p class="text-xs text-subtle">{{ $a->machine?->code }}</p></td>
                    <td data-label="Status"><x-ui.badge :status="$a->status" dot /></td>
                    <td data-label="Started" class="text-sm text-muted">{{ $a->starts_at?->format('d M Y') ?? '—' }}</td>
                    <td data-label="Valid until">{{ $a->valid_until?->format('d M Y') ?? '—' }}@if ($days !== null)<p class="text-xs {{ $days < 0 ? 'text-bad' : ($days <= 30 ? 'text-warn' : 'text-subtle') }}">{{ $days < 0 ? 'expired '.abs($days).' days ago' : 'in '.$days.' days' }}</p>@endif</td>
                    <td data-label="Notes" class="text-sm text-muted">{{ $a->suspended_reason ?? ($a->fee_waived ? 'Fee waived' : '—') }}</td>
                </tr>
            @endforeach
        </x-ui.table>
    @endif
</x-app-layout>
