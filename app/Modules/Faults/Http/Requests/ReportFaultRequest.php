<?php

namespace App\Modules\Faults\Http\Requests;

use App\Enums\FaultType;
use App\Enums\Severity;
use Illuminate\Foundation\Http\FormRequest;

/** M1-3 · The fault report form (public QR page and the signed-in form share it). */
class ReportFaultRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // anyone may report (BR-11); guests are rate-limited on the route
    }

    public function rules(): array
    {
        return [
            'type' => ['required', 'in:'.implode(',', FaultType::values())],
            'severity' => ['required', 'in:'.implode(',', Severity::values())],
            'description' => ['required', 'string', 'min:10', 'max:1000'],
            'reporter_name' => ['nullable', 'string', 'max:120'],
            'reporter_contact' => ['nullable', 'string', 'max:120'],
            'website' => ['nullable', 'max:0'], // honeypot: people never see it, bots fill it in
        ];
    }

    public function messages(): array
    {
        return [
            'type.required' => 'Choose what kind of problem it is.',
            'description.min' => 'Please describe the problem in a few more words (at least 10 characters).',
        ];
    }
}
