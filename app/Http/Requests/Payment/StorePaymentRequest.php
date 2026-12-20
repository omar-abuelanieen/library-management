<?php

namespace App\Http\Requests\Payment;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StorePaymentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool { return true; }   

protected function prepareForValidation(): void
{
    $this->merge(['idempotency_key' => $this->header('Idempotency-Key')]);
}

public function rules(): array
{
    return [
        'amount_minor'    => ['required', 'integer', 'min:1'],
        'method'          => ['required', 'in:card,cash'],
        'idempotency_key' => ['required', 'string', 'max:100'],
    ];
}
}
