{{--
    One labelled form row: label + control + hint + validation error.
    <x-ui.field label="Machine name" name="name" hint="Shown on the public map" required>
        <x-ui.input name="name" :value="old('name', $machine->name)" />
    </x-ui.field>
    Works for select/textarea too. The error bag is read automatically from $errors.
--}}
@props(['label', 'name', 'hint' => null, 'required' => false, 'bag' => 'default'])
<div {{ $attributes->class('space-y-1.5') }}>
    <label for="{{ $name }}" class="flex items-center gap-1 text-[11px] font-extrabold uppercase italic tracking-wider text-muted">
        {{ $label }}@if ($required)<span class="text-brand" aria-hidden="true">*</span>@endif
    </label>
    {{ $slot }}
    @if ($hint)<p class="text-xs text-subtle">{{ $hint }}</p>@endif
    <x-ui.error :messages="$errors->getBag($bag)->get($name)" />
</div>
