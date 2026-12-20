
<x-app-layout title="Restock history" :crumbs="['Restock history']">

    <x-ui.page-header
        eyebrow="M4-2"
        title="Restock history"
        subtitle="Completed restock visits and item-level stock changes"
    >
        <x-ui.button
            :href="route('company.replenishments.csv', request()->query())"
            variant="secondary"
            icon="download"
        >
            Download filtered CSV
        </x-ui.button>
    </x-ui.page-header>

    {{-- Search and filters --}}
    <form method="GET" class="mb-4 grid gap-2 rounded-xl border border-line bg-surface p-3 sm:grid-cols-4">

        <input
            name="machine"
            value="{{ request('machine') }}"
            placeholder="Machine name or code"
            class="rounded-lg border border-line bg-surface p-2 text-sm"
        >

        <input
            name="person"
            value="{{ request('person') }}"
            placeholder="Relay Agent"
            class="rounded-lg border border-line bg-surface p-2 text-sm"
        >

        <input
            type="date"
            name="from"
            value="{{ request('from') }}"
            class="rounded-lg border border-line bg-surface p-2 text-sm"
        >

        <div class="flex gap-2">
            <input
                type="date"
                name="to"
                value="{{ request('to') }}"
                class="min-w-0 flex-1 rounded-lg border border-line bg-surface p-2 text-sm"
            >

            <button
                type="submit"
                class="rounded-lg bg-brand px-3 text-white"
            >
                Filter
            </button>
        </div>

    </form>

    {{-- Replenishment history --}}
    @if ($visits->isEmpty())

        <x-ui.empty-state
            icon="history"
            title="No visits found"
            message="Change your filters or complete a restock task."
        />

    @else

        <x-ui.table>

            <x-slot:head>
                <tr>
                    <th>When</th>
                    <th>Machine</th>
                    <th>Relay Agent</th>
                    <th>Slots</th>
                    <th>Units added</th>
                    <th>Details</th>
                </tr>
            </x-slot:head>

            @foreach ($visits as $v)

                <tr>
                    <td>
                        {{ $v->performed_at->format('d M Y, H:i') }}
                    </td>

                    <td>
                        <b>{{ $v->machine?->name }}</b>
                        <p class="text-xs text-muted">
                            {{ $v->machine?->code }}
                        </p>
                    </td>

                    <td>
                        {{ $v->operator?->name ?? '—' }}
                    </td>

                    <td>
                        {{ $v->items_count }}
                    </td>

                    <td class="font-bold">
                        {{ $v->units_added }}
                    </td>

                    <td>
                        <a
                            class="text-brand underline"
                            href="{{ route('company.replenishments.show', $v) }}"
                        >
                            Details
                        </a>
                    </td>
                </tr>

            @endforeach

        </x-ui.table>

        <div class="mt-4">
            {{ $visits->links() }}
        </div>

    @endif

</x-app-layout>
