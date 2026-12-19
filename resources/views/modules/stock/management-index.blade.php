<x-app-layout title="Stock management" :crumbs="['Stock management']">
    <x-ui.page-header title="Stock management" subtitle="Choose a machine to view, update and track stock." />
    <form method="GET" class="mb-4 flex flex-wrap gap-2">
        <x-ui.input name="q" :value="request('q')" placeholder="Machine code or name" />
        <x-ui.button type="submit">Search</x-ui.button>
    </form>
    @forelse ($machines as $machine)
        <div class="mb-3 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-line bg-surface p-4">
            <div><b>{{ $machine->name }}</b><p class="text-sm text-muted">{{ $machine->code }} · {{ $machine->slots_count }} slots</p></div>
            <div class="flex flex-wrap gap-2 text-xs text-muted">
                @foreach ($machine->slots as $slot)
                    <span class="rounded-lg border border-line px-2 py-1">{{ $slot->slot_code }}: {{ $slot->current_qty }}/{{ $slot->capacity }}</span>
                @endforeach
            </div>
            <x-ui.button :href="route($area.'.stock.show', $machine)">Manage stock</x-ui.button>
        </div>
    @empty
        <p class="text-muted">No machines available.</p>
    @endforelse
    {{ $machines->links() }}
</x-app-layout>
