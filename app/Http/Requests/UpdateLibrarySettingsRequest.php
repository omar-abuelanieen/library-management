<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateLibrarySettingsRequest extends FormRequest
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
    'reservation_pickup_hours' => ['sometimes', 'integer', 'min:1', 'max:720'],
    'late_fine_daily_rate_minor' => ['sometimes', 'integer', 'min:0'],
    'lost_fine_amount_minor' => ['sometimes', 'integer', 'min:0'],
    'balance_limit_minor' => ['sometimes', 'integer', 'min:0'],
    'late_grace_days' => ['sometimes', 'integer', 'min:0', 'max:30'],
];
    }
}

