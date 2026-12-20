<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ReturnBorrowingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
       return [
    'is_damaged' => ['required', 'boolean'],
    'damage_amount_minor' => ['required_if_accepted:is_damaged', 'integer', 'min:1'],
    'damage_reason' => ['required_if_accepted:is_damaged', 'string', 'max:255'],
    'photos' => ['sometimes', 'array', 'max:10'],
    'photos.*' => ['image', 'max:5120'],
];
    }
}
