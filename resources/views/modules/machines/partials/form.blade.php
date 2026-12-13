{{-- M1-1 · Machine form shared by Add and Edit. Needs $machine (new Machine on Add). --}}
@php($editing = $machine->exists)
<div class="grid gap-6 lg:grid-cols-5">
    <x-ui.card class="lg:col-span-2" title="Machine details" :subtitle="$editing ? $machine->code : 'The code (VND-0001, …) is given automatically when you save.'">
        <div class="space-y-4">
            <x-ui.field label="Name" name="name" hint="Shown on the public map, e.g. the building or campus." required>
                <x-ui.input name="name" :value="old('name', $machine->name)" maxlength="120" required placeholder="BRAC University - Merul Badda Campus" />
            </x-ui.field>
            <x-ui.field label="Model" name="model">
                <x-ui.input name="model" :value="old('model', $machine->model)" maxlength="60" placeholder="VM-350" />
            </x-ui.field>
            <x-ui.field label="Address" name="address" hint="Filled from the map when you pick a point; you can edit it." required>
                <x-ui.textarea name="address" rows="2" maxlength="255" required>{{ old('address', $machine->address) }}</x-ui.textarea>
            </x-ui.field>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
                <x-ui.field label="Contact person" name="contact_name">
                    <x-ui.input name="contact_name" :value="old('contact_name', $machine->contact_name)" maxlength="120" />
                </x-ui.field>
                <x-ui.field label="Contact phone" name="contact_phone">
                    <x-ui.input name="contact_phone" type="tel" :value="old('contact_phone', $machine->contact_phone)" maxlength="30" placeholder="01700000000" />
                </x-ui.field>
            </div>
        </div>
    </x-ui.card>

    <x-ui.card class="lg:col-span-3" title="Location" subtitle="Click the map where the machine stands, drag the pin, or search an address.">
        <x-map.location-picker :lat="old('lat', $machine->lat)" :lng="old('lng', $machine->lng)" address-input="address" height="24rem" />
    </x-ui.card>
</div>

<div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
    <x-ui.button :href="$editing ? route('admin.machines.show', $machine) : route('admin.machines.index')" variant="ghost">Cancel</x-ui.button>
    <x-ui.button type="submit" :icon="$editing ? 'check' : 'plus'">{{ $editing ? 'Save changes' : 'Add machine' }}</x-ui.button>
</div>
