<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReturnBorrowingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'is_damaged'          => ['required', 'boolean'],
            'damage_amount_minor' => ['required_if_accepted:is_damaged', 'integer', 'min:1'],
            'damage_reason'       => ['required_if_accepted:is_damaged', 'string', 'max:255'],
            'photos'              => [
                'sometimes', 'array', 'max:10',
                Rule::prohibitedIf(! $this->boolean('is_damaged')),
            ],
            'photos.*'            => ['image', 'max:5120'],
        ];
    }
}