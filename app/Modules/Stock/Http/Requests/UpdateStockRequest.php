<?php

namespace App\Modules\Stock\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user && $user->isActive() && ($user->isAdmin() || $user->isOperator() || $user->isDistributor());
    }

    public function rules(): array
    {
        return ['slot_code' => ['required', 'string', 'max:10'], 'quantity' => ['required', 'integer', 'min:0', 'max:65535']];
    }
}
