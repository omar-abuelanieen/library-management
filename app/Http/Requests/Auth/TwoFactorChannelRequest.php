<?php
// app/Http/Requests/Auth/TwoFactorChannelRequest.php
namespace App\Http\Requests\Auth;

use App\Enums\TwoFactorChannel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TwoFactorChannelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'channel' => ['required', Rule::enum(TwoFactorChannel::class)],
        ];
    }
}
