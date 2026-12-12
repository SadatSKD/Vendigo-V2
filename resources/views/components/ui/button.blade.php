@props([
    'variant' => 'primary', // primary | secondary | outline | ghost | danger
    'size' => 'md',         // sm | md | lg
    'href' => null,
    'type' => 'button',
    'icon' => null,
    'iconRight' => null,
])
@php
    $variants = [
        'primary' => 'bg-brand text-brand-ink shadow-glow hover:bg-brand-soft active:translate-y-px',
        'secondary' => 'border border-line-strong bg-surface-2 text-fg hover:border-brand/60 hover:text-brand',
        'outline' => 'border border-brand/60 text-brand hover:bg-brand hover:text-brand-ink',
        'ghost' => 'text-muted hover:bg-surface-2 hover:text-fg',
        'danger' => 'border border-bad/40 bg-bad/10 text-bad hover:bg-bad hover:text-canvas',
    ];
    $sizes = ['sm' => 'px-3 py-1.5 text-[11px]', 'md' => 'px-5 py-2.5 text-xs', 'lg' => 'px-6 py-3.5 text-sm'];
    $iconSize = ['sm' => 4, 'md' => 4, 'lg' => 5][$size] ?? 4;
    $classes = 'inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-xl font-display font-extrabold uppercase italic tracking-wide transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2 focus-visible:ring-offset-canvas disabled:pointer-events-none disabled:opacity-50 '
        .($variants[$variant] ?? $variants['primary']).' '.($sizes[$size] ?? $sizes['md']);
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>
        @if ($icon)<x-ui.icon :name="$icon" :size="$iconSize" />@endif
        {{ $slot }}
        @if ($iconRight)<x-ui.icon :name="$iconRight" :size="$iconSize" />@endif
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>
        @if ($icon)<x-ui.icon :name="$icon" :size="$iconSize" />@endif
        {{ $slot }}
        @if ($iconRight)<x-ui.icon :name="$iconRight" :size="$iconSize" />@endif
    </button>
@endif
