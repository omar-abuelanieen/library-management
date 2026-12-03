<?php
// app/Services/PasswordResetService.php
namespace App\Services;

use App\Events\PasswordResetRequested;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

class PasswordResetService
{
    public function request(string $email): void
    {
        event(new PasswordResetRequested($email));
    }

    public function reset(array $data): void
    {
        $status = Password::broker()->reset(
            Arr::only($data, ['email', 'token', 'password']),
            function (User $user, string $password) {
                // تغيير الباسورد ومسح التوكنات لازم يحصلوا مع بعض أو ميحصلوش
                DB::transaction(function () use ($user, $password) {
                    $user->forceFill(['password' => $password])->save();
                    $user->tokens()->delete();
                });
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            // توكن غلط، منتهي، مستخدم، أو إيميل مش موجود: نفس الرسالة بالظبط
            throw ValidationException::withMessages([
                'token' => [__('password_reset.invalid')],
            ]);
        }
    }
}
