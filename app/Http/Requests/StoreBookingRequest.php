<?php

namespace App\Http\Requests;

use App\Settings\BookingSettings;
use Illuminate\Foundation\Http\FormRequest;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; 
    }

    public function rules(): array
    {
        $today = now(config('app.library_timezone'));
        $last = $today->copy()->addDays(app(BookingSettings::class)->max_days_ahead);

        return [
            'title_id' => ['required', 'integer', 'exists:titles,id'],
            'start_date' => ['required', 'date_format:Y-m-d',
                'after_or_equal:'.$today->toDateString(),
                'before_or_equal:'.$last->toDateString()],
            'end_date' => ['required', 'date_format:Y-m-d',
                'after_or_equal:start_date'],
        ];
    }
}