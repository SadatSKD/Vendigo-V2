{{--
    M1-3 · Fault report fields shared by the public QR page and the signed-in form.
    Needs $typeOptions, $severityOptions. $guest = true adds the optional name / contact and the honeypot.
--}}
@php
    use App\Enums\FaultType;
    $guest = $guest ?? false;
@endphp
<x-ui.field label="What is wrong?" name="type" required>
    <x-ui.select name="type" :selected="old('type')" placeholder="Choose the problem" required
        :options="collect(FaultType::cases())->mapWithKeys(fn ($t) => [$t->value => $t->label().($t->category() === \App\Enums\FaultCategory::Hardware ? ' (hardware)' : '')])->all()" />
</x-ui.field>
<p class="-mt-2 text-xs text-muted">Hardware problems (payment, motor, power, connection, damage) go straight to Vendigo's technicians.</p>

<fieldset>
    <legend class="mb-2 text-sm font-semibold">How bad is it? <span class="text-bad">*</span></legend>
    <div class="grid grid-cols-3 gap-2">
        @foreach ($severityOptions as $value => $label)
            <label class="cursor-pointer">
                <input type="radio" name="severity" value="{{ $value }}" class="peer sr-only" @checked(old('severity', 'medium') === $value) required>
                <span class="block rounded-xl border border-line bg-surface-2 px-3 py-2.5 text-center text-sm font-bold transition peer-checked:border-brand peer-checked:bg-brand/10 peer-checked:text-brand peer-focus-visible:ring-2 peer-focus-visible:ring-brand">{{ $label }}</span>
            </label>
        @endforeach
    </div>
    @error('severity')<p class="mt-1 text-xs font-semibold text-bad">{{ $message }}</p>@enderror
</fieldset>

<x-ui.field label="Describe the problem" name="description" hint="What happened, which slot, any error on the screen." required>
    <x-ui.textarea name="description" rows="4" maxlength="1000" required placeholder="e.g. Paid by card for A3 but nothing dropped; the screen shows ERR 52.">{{ old('description') }}</x-ui.textarea>
</x-ui.field>

@if ($guest)
    <div class="grid gap-4 sm:grid-cols-2">
        <x-ui.field label="Your name" name="reporter_name" hint="Optional">
            <x-ui.input name="reporter_name" :value="old('reporter_name')" maxlength="120" autocomplete="name" />
        </x-ui.field>
        <x-ui.field label="Phone or email" name="reporter_contact" hint="Optional, only if you want to hear back">
            <x-ui.input name="reporter_contact" :value="old('reporter_contact')" maxlength="120" autocomplete="tel" />
        </x-ui.field>
    </div>
    {{-- Honeypot: hidden from people, bots fill it in and their report is dropped --}}
    <div class="hidden" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
@endif
