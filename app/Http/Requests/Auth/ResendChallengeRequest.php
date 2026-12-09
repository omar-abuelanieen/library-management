<?php
// app/Http/Requests/Auth/ResendChallengeRequest.php
namespace App\Http\Requests\Auth;

use App\Enums\TwoFactorPurpose;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ResendChallengeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'challenge_id' => ['required', 'string'],
            'purpose' => ['required', Rule::enum(TwoFactorPurpose::class)
                ->only([TwoFactorPurpose::Confirmation, TwoFactorPurpose::Phone])],
        ];
    }
}
