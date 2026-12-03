<?php
// app/Http/Requests/Auth/ResetPasswordRequest.php
namespace App\Http\Requests\Auth;

use App\Support\UserRules;
use Illuminate\Foundation\Http\FormRequest;

class ResetPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email'],
            'token' => ['required', 'string'],
            'password' => [...UserRules::password(), 'confirmed'],
        ];
    }
}
