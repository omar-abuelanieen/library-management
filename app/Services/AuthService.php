<?php
// app/Services/AuthService.php
namespace App\Services;

use App\Enums\Role;
use App\Enums\TwoFactorChannel;
use App\Enums\TwoFactorPurpose;
use App\Models\TwoFactorChallenge;
use App\Models\User;
use App\Support\SignInResult;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function __construct(private OtpService $otp) {}

    public function register(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $user = User::create($data);
            $user->assignRole(Role::Member->value);

            return [$user, $this->issueToken($user)];
        });
    }

    public function login(string $email, string $password): SignInResult
    {
        $user = User::where('email', $email)->first();

        // بنعمل check دايمًا حتى لو اليوزر مش موجود، عشان وقت الرد ميكشفش وجود الإيميل
        $hash = $user?->password ?? Hash::make(Str::random());

        if (! Hash::check($password, $hash) || ! $user) {
            throw new AuthenticationException('Invalid credentials.');
        }

        return $this->signIn($user);
    }

    // الباب الوحيد لفتح جلسة بعد التأكد من هوية اليوزر (باسورد دلوقتي، وsocial login في M10)
    public function signIn(User $user): SignInResult
    {
        if (! $user->two_factor_enabled) {
            return new SignInResult($user, token: $this->issueToken($user));
        }

        $channel = $user->two_factor_channel ?? TwoFactorChannel::Email;
        $destination = $channel->destinationFor($user);

        // SMS مفعّلة بس الرقم مش مؤكد (أو اتشال): نرجع للإيميل بدل ما نقفل اليوزر برا حسابه
        if ($destination === null) {
            $channel = TwoFactorChannel::Email;
            $destination = $user->email;
        }

        $challenge = $this->otp->issue($user, TwoFactorPurpose::Login, $channel, $destination);

        return new SignInResult($user, challenge: $challenge);
    }

    public function completeTwoFactor(string $challengeId, string $code): SignInResult
    {
        $challenge = $this->otp->verify($challengeId, $code, TwoFactorPurpose::Login);

        // لو الحساب اتمسح (soft delete) بعد إصدار الكود، العلاقة بترجّع null
        $user = $challenge->user ?? throw ValidationException::withMessages([
            'code' => [__('two_factor.invalid_code')],
        ]);

        return new SignInResult($user, token: $this->issueToken($user));
    }

    public function resendTwoFactor(string $challengeId): TwoFactorChallenge
    {
        return $this->otp->resend($challengeId, TwoFactorPurpose::Login);
    }

    public function logout(User $user): void
    {
        $token = $user->currentAccessToken();
 
        if ($token instanceof \Laravel\Sanctum\PersonalAccessToken) {
            $token->delete();
        }
    }

    private function issueToken(User $user): string
    {
        return $user->createToken('api')->plainTextToken;
    }
}
