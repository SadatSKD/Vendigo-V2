{{-- <x-ui.empty-state icon="machine" title="No machines yet" message="..."> <x-ui.button>Add machine</x-ui.button> </x-ui.empty-state> --}}
@props(['icon' => 'info', 'title', 'message' => null])
<div {{ $attributes->class('flex flex-col items-center justify-center gap-3 rounded-2xl border border-dashed border-line-strong bg-surface/60 px-6 py-12 text-center') }}>
    <span class="grid size-14 place-items-center rounded-2xl bg-surface-2 text-muted ring-1 ring-line">
        <x-ui.icon :name="$icon" :size="6" />
    </span>
    <div>
        <h3 class="vnd-heading text-lg">{{ $title }}</h3>
        @if ($message)<p class="mx-auto mt-1 max-w-md text-sm text-muted">{{ $message }}</p>@endif
    </div>
    @if (trim($slot))<div class="mt-1 flex flex-wrap justify-center gap-2">{{ $slot }}</div>@endif
</div>
