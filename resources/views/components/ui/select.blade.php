{{--
    <x-ui.select name="status" :options="App\Enums\FaultStatus::options()" :selected="old('status')" placeholder="Any status" />
--}}
@props(['name', 'options' => [], 'selected' => null, 'placeholder' => null, 'bag' => 'default'])
@php
    $invalid = $errors->getBag($bag)->has($name);
    $classes = 'block w-full rounded-xl border bg-surface-2 px-3.5 py-2.5 text-sm text-fg shadow-none transition focus:border-brand focus:ring-1 focus:ring-brand disabled:opacity-50 '
        .($invalid ? 'border-bad/70' : 'border-line hover:border-line-strong');
@endphp
<select name="{{ $name }}" id="{{ $attributes->get('id', $name) }}" {{ $attributes->except('id')->merge(['class' => $classes]) }}>
    @if ($placeholder !== null)<option value="">{{ $placeholder }}</option>@endif
    @foreach ($options as $value => $label)
        <option value="{{ $value }}" @selected((string) $selected === (string) $value)>{{ $label }}</option>
    @endforeach
    {{ $slot }}
</select>
