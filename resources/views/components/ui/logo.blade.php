@props(['mark' => false, 'size' => 'md'])
@php
    $box = ['sm' => 'size-8', 'md' => 'size-10', 'lg' => 'size-14'][$size] ?? 'size-10';
    $word = ['sm' => 'text-xl', 'md' => 'text-2xl', 'lg' => 'text-4xl'][$size] ?? 'text-2xl';
@endphp
<span {{ $attributes->class('inline-flex items-center gap-2.5') }}>
    <span class="relative grid {{ $box }} place-items-center rounded-xl bg-surface-2 ring-1 ring-line-strong">
        <svg viewBox="0 0 32 32" class="size-[62%]" aria-hidden="true">
            <path d="M5 7h5.2l5.8 13.2L21.8 7H27L18.4 26h-4.8z" fill="#b8f400"/>
            <circle cx="26.5" cy="25.5" r="2.4" fill="#b8f400"/>
        </svg>
    </span>
    @unless ($mark)
        <span class="vnd-heading {{ $word }} leading-none text-brand">Vendigo</span>
    @endunless
</span>
