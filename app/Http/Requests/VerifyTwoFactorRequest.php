<?php
// app/Http/Requests/Auth/VerifyTwoFactorRequest.php
namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class VerifyTwoFactorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'challenge_id' => ['required', 'string'],
            'code' => ['required', 'string', 'digits:'.config('two_factor.code_length')],
        ];
    }
}
