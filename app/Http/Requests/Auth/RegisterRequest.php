<?php
// app/Http/Requests/Auth/RegisterRequest.php
namespace App\Http\Requests\Auth;

use App\Support\UserRules;
use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => UserRules::name(),
            'email' => UserRules::email(),
            'password' => [...UserRules::password(), 'confirmed'],
        ];
    }
}
