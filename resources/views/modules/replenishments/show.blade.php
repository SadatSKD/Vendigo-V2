
<x-app-layout title="Restock details" :crumbs="['Restock history', 'Details']">

    <x-ui.page-header
        eyebrow="M4-2"
        title="Restock details"
        :subtitle="$replenishment->machine?->name.' · '.$replenishment->performed_at->format('d M Y, H:i')"
    />

    {{-- Replenishment information --}}
    <x-ui.card>

        <div class="space-y-3">

            <p>
                <b>Machine:</b>
                {{ $replenishment->machine?->name }}
                ({{ $replenishment->machine?->code }})
            </p>

            <p>
                <b>Relay Agent:</b>
                {{ $replenishment->operator?->name ?? '—' }}
            </p>

            <p>
                <b>Completed:</b>
                {{ $replenishment->performed_at->format('d M Y, H:i:s') }}
            </p>

        </div>

    </x-ui.card>

    {{-- Replenished items --}}
    <div class="mt-4">

        <x-ui.table>

            <x-slot:head>
                <tr>
                    <th>Slot</th>
                    <th>Product</th>
                    <th>Before</th>
                    <th>Added</th>
                    <th>After</th>
                </tr>
            </x-slot:head>

            @forelse ($replenishment->items as $i)

                <tr>

                    <td>
                        {{ $i->slot?->slot_code ?? '—' }}
                    </td>

                    <td>
                        {{ $i->product?->name ?? '—' }}
                    </td>

                    <td>
                        {{ $i->qty_before }}
                    </td>

                    <td class="font-bold">
                        +{{ $i->qty_added }}
                    </td>

                    <td>
                        {{ $i->qty_after }}
                    </td>

                </tr>

            @empty

                <tr>
                    <td colspan="5" class="py-6 text-center text-muted">
                        No replenishment items found.
                    </td>
                </tr>

            @endforelse

        </x-ui.table>

    </div>

</x-app-layout>
