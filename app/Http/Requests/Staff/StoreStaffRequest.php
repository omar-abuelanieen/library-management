<?php
// app/Http/Requests/Staff/StoreStaffRequest.php
namespace App\Http\Requests\Staff;

use App\Enums\Role;
use App\Support\UserRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // الصلاحية بتتفحص في الـ Controller بعد ما نعرف الدور المطلوب
    }

    public function rules(): array
    {
        return [
            'name' => UserRules::name(),
            'email' => UserRules::email(),
            'password' => UserRules::password(),
            'role' => ['required', Rule::enum(Role::class)->only([Role::Admin, Role::Librarian])],
        ];
    }
}
