<?php

namespace App\Modules\Machines\Http\Requests;

use App\Models\Machine;
use Illuminate\Foundation\Http\FormRequest;

/**
 * M1-1 · Admin add / edit machine. The location comes from the Google Maps picker
 * (<x-map.location-picker>), which writes `lat` and `lng`; both can also be typed by hand.
 */
class MachineRequest extends FormRequest
{
    public function authorize(): bool
    {
        $machine = $this->route('machine');

        return $machine instanceof Machine
            ? $this->user()->can('update', $machine)
            : $this->user()->can('create', Machine::class);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'model' => ['nullable', 'string', 'max:60'],
            'address' => ['required', 'string', 'max:255'],
            'contact_name' => ['nullable', 'string', 'max:120'],
            'contact_phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{6,30}$/'],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ];
    }

    public function messages(): array
    {
        return [
            'lat.required' => 'Pick the machine\'s location on the map (or type the latitude).',
            'lng.required' => 'Pick the machine\'s location on the map (or type the longitude).',
            'lat.between' => 'Latitude must be between -90 and 90.',
            'lng.between' => 'Longitude must be between -180 and 180.',
            'contact_phone.regex' => 'Use digits, spaces, + or - only.',
        ];
    }

    /** Coordinates are stored with 7 decimals (about 1 cm), the same precision as the column. */
    public function machineData(): array
    {
        $data = $this->validated();
        $data['lat'] = round((float) $data['lat'], 7);
        $data['lng'] = round((float) $data['lng'], 7);

        return $data;
    }
}
