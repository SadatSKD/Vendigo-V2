{{--
    <x-ui.input name="email" type="email" :value="old('email')" icon="user" />
    id defaults to name; turns red automatically when $errors has that field.
--}}
@props(['name', 'type' => 'text', 'icon' => null, 'bag' => 'default'])
@php
    $invalid = $errors->getBag($bag)->has($name);
    $classes = 'block w-full rounded-xl border bg-surface-2 py-2.5 text-sm text-fg placeholder-subtle shadow-none transition focus:border-brand focus:ring-1 focus:ring-brand disabled:opacity-50 '
        .($invalid ? 'border-bad/70' : 'border-line hover:border-line-strong').($icon ? ' pl-10 pr-3.5' : ' px-3.5');
@endphp
<div class="relative">
    @if ($icon)
        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-subtle"><x-ui.icon :name="$icon" :size="4" /></span>
    @endif
    <input type="{{ $type }}" name="{{ $name }}" id="{{ $attributes->get('id', $name) }}"
           {{ $attributes->except('id')->merge(['class' => $classes]) }}
           @if ($invalid) aria-invalid="true" @endif>
</div>
