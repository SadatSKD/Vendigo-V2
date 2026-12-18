<?php

namespace App\Modules\Restock\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RestockActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return match ($this->route()->getActionMethod()) {
            'edit' => ['quantities' => ['required', 'array', 'min:1'], 'quantities.*' => ['required', 'integer', 'min:1', 'max:65535']],
            'assign' => ['operator_id' => ['required', 'integer'], 'scheduled_for' => ['required', 'date_format:Y-m-d']],
            'complete' => ['quantities' => ['required', 'array', 'min:1'], 'quantities.*' => ['required', 'integer', 'min:0', 'max:65535']],
            default => [],
        };
    }
}
