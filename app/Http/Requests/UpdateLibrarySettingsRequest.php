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
            'pickup_hours' => ['sometimes', 'integer', 'min:1', 'max:720'],
            'max_borrow_days' => ['sometimes', 'integer', 'min:1', 'max:365'],
            'late_fine_per_day_minor' => ['sometimes', 'integer', 'min:0'],
            'lost_fine_amount_minor' => ['sometimes', 'integer', 'min:0'],
            'invoice_overdue_after_days' => ['sometimes', 'integer', 'min:0', 'max:365'],
            'overdue_balance_limit_minor' => ['sometimes', 'integer', 'min:0'],
        ];
    }
}

