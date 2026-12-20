@props(['name', 'rows' => 4, 'bag' => 'default'])
@php
    $invalid = $errors->getBag($bag)->has($name);
    $classes = 'block w-full rounded-xl border bg-surface-2 px-3.5 py-2.5 text-sm text-fg placeholder-subtle shadow-none transition focus:border-brand focus:ring-1 focus:ring-brand disabled:opacity-50 '
        .($invalid ? 'border-bad/70' : 'border-line hover:border-line-strong');
@endphp
<textarea name="{{ $name }}" id="{{ $attributes->get('id', $name) }}" rows="{{ $rows }}" {{ $attributes->except('id')->merge(['class' => $classes]) }}>{{ $slot }}</textarea>
