{{--
    <x-ui.modal name="edit-slot" title="Edit slot" max-width="lg"> ...body... </x-ui.modal>
    Open:  <x-ui.button x-on:click.prevent="$dispatch('open-modal', 'edit-slot')">Edit</x-ui.button>
    Close: $dispatch('close-modal', 'edit-slot')   (Esc and clicking the backdrop also close it)
    :show="true" opens it on page load (useful after validation errors).
--}}
@props(['name', 'title' => null, 'show' => false, 'maxWidth' => 'md'])
@php
    $width = ['sm' => 'sm:max-w-sm', 'md' => 'sm:max-w-md', 'lg' => 'sm:max-w-lg', 'xl' => 'sm:max-w-xl', '2xl' => 'sm:max-w-2xl'][$maxWidth] ?? 'sm:max-w-md';
@endphp
<div x-data="{ show: @js($show) }"
     x-init="$watch('show', v => document.body.classList.toggle('overflow-y-hidden', v))"
     x-on:open-modal.window="$event.detail === '{{ $name }}' ? show = true : null"
     x-on:close-modal.window="$event.detail === '{{ $name }}' ? show = false : null"
     x-on:keydown.escape.window="show = false"
     x-show="show" x-cloak
     class="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-6" role="dialog" aria-modal="true">
    <div x-show="show" x-transition.opacity.duration.200ms x-on:click="show = false" class="absolute inset-0 bg-canvas/80 backdrop-blur-sm"></div>
    <div x-show="show"
         x-transition:enter="transition ease-out duration-200" x-transition:enter-start="translate-y-4 opacity-0 sm:scale-95" x-transition:enter-end="translate-y-0 opacity-100 sm:scale-100"
         x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="translate-y-2 opacity-0"
         class="relative max-h-[90vh] w-full overflow-y-auto rounded-t-3xl border border-line-strong bg-surface p-6 shadow-card sm:rounded-3xl {{ $width }}">
        <div class="mb-4 flex items-start justify-between gap-4">
            @if ($title)<h2 class="vnd-heading text-xl">{{ $title }}</h2>@else<span></span>@endif
            <button type="button" x-on:click="show = false" class="-mr-1 -mt-1 rounded-lg p-1.5 text-muted hover:bg-surface-2 hover:text-fg" aria-label="Close"><x-ui.icon name="x" /></button>
        </div>
        {{ $slot }}
    </div>
</div>
