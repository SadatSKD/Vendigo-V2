{{--
    <x-ui.table>
        <x-slot:head><tr><th>Machine</th><th>Status</th><th class="text-right">Qty</th></tr></x-slot:head>
        @foreach ($rows as $row)
            <tr><td data-label="Machine">...</td><td data-label="Status">...</td><td data-label="Qty" class="text-right">...</td></tr>
        @endforeach
        <x-slot:empty> optional: shown by you with <x-ui.empty-state> when there are no rows </x-slot:empty>
    </x-ui.table>
    Give every <td> a data-label: on phones the table turns into stacked cards.
--}}
@props(['head'])
<div {{ $attributes->class('overflow-hidden rounded-2xl border border-line bg-surface shadow-card') }}>
    <div class="overflow-x-auto">
        <table class="vnd-table vnd-table-stack w-full">
            <thead class="bg-head">{{ $head }}</thead>
            <tbody>{{ $slot }}</tbody>
        </table>
    </div>
</div>
