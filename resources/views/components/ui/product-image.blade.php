{{-- Product photo, or a neat tile when there is none. <x-ui.product-image :src="$product->image_url" :alt="$product->name" size="12" /> (size = Tailwind units) --}}
@props(['src' => null, 'alt' => '', 'size' => 12])
@php($px = (int) $size * 4)
@if ($src)
    <img src="{{ $src }}" alt="{{ $alt }}" loading="lazy" width="{{ $px }}" height="{{ $px }}" {{ $attributes->class(['shrink-0 rounded-xl bg-surface-2 object-contain ring-1 ring-line']) }} style="width: {{ $size / 4 }}rem; height: {{ $size / 4 }}rem">
@else
    <span {{ $attributes->class(['grid shrink-0 place-items-center rounded-xl bg-surface-2 text-subtle ring-1 ring-line']) }} style="width: {{ $size / 4 }}rem; height: {{ $size / 4 }}rem" role="img" aria-label="{{ $alt }}"><x-ui.icon name="package" :size="5" /></span>
@endif
