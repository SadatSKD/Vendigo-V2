{{-- Initials chip with a stable colour per name. <x-ui.avatar :name="$user->name" size="md" /> --}}
@props(['name', 'size' => 'md'])
@php
    $palette = ['bg-[#c2185b]', 'bg-[#7b3ff2]', 'bg-[#0e8f7e]', 'bg-[#d9772b]', 'bg-[#2f6fed]', 'bg-[#a3398f]'];
    $color = $palette[abs(crc32($name)) % count($palette)];
    $initials = collect(preg_split('/\s+/', trim($name)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
    $sizes = ['sm' => 'size-8 text-[11px]', 'md' => 'size-10 text-xs', 'lg' => 'size-14 text-base'];
@endphp
<span {{ $attributes->class(['inline-grid shrink-0 place-items-center rounded-full font-display font-extrabold text-white', $color, $sizes[$size] ?? $sizes['md']]) }} title="{{ $name }}">{{ $initials }}</span>
