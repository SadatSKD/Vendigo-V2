{{--
    <x-ui.card title="Slots & stock" subtitle="Current quantity in this machine">
        <x-slot:actions><x-ui.button size="sm">Add</x-ui.button></x-slot:actions>
        ...content...
    </x-ui.card>
    Use :flush="true" when the body is a table or list that should touch the edges.
--}}
@props(['title' => null, 'subtitle' => null, 'flush' => false, 'actions' => null])
<section {{ $attributes->class('overflow-hidden rounded-2xl border border-line bg-surface shadow-card') }}>
    @if ($title || $actions)
        <header class="flex flex-wrap items-center justify-between gap-3 px-5 pt-5 {{ $flush ? 'pb-4' : '' }}">
            <div class="min-w-0">
                @if ($title)<h2 class="vnd-heading text-lg leading-tight">{{ $title }}</h2>@endif
                @if ($subtitle)<p class="mt-0.5 text-xs text-muted">{{ $subtitle }}</p>@endif
            </div>
            @if ($actions)<div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>@endif
        </header>
    @endif
    <div @class(['p-5' => ! $flush, 'pt-4' => ! $flush && ($title || $actions)])>
        {{ $slot }}
    </div>
</section>
