{{-- <x-ui.page-header title="Machines" subtitle="..." eyebrow="Network"> <x-ui.button>Add</x-ui.button> </x-ui.page-header> --}}
@props(['title', 'subtitle' => null, 'eyebrow' => null])
<div {{ $attributes->class('mb-7 flex flex-wrap items-end justify-between gap-4') }}>
    <div class="min-w-0">
        @if ($eyebrow)<p class="vnd-eyebrow mb-1.5 text-brand">{{ $eyebrow }}</p>@endif
        <h1 class="vnd-heading text-3xl leading-none sm:text-4xl" style="text-wrap: balance">{{ $title }}</h1>
        @if ($subtitle)<p class="mt-2 max-w-2xl text-sm text-muted">{{ $subtitle }}</p>@endif
    </div>
    @if (trim($slot))
        <div class="flex flex-wrap items-center gap-2">{{ $slot }}</div>
    @endif
</div>
