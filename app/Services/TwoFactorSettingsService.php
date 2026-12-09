<?php
// app/Services/TwoFactorSettingsService.php
namespace App\Services;

use App\Enums\TwoFactorChannel;
use App\Enums\TwoFactorPurpose;
use App\Exceptions\ConfirmationRequiredException;
use App\Exceptions\ConflictException;
use App\Models\TwoFactorChallenge;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class TwoFactorSettingsService
{
    public function __construct(private OtpService $otp) {}

    // --- التأكيد قبل التعديل ---

    public function requestConfirmation(User $user): TwoFactorChallenge
    {
        return $this->otp->issueOnUserChannel($user, TwoFactorPurpose::Confirmation);
    }

    public function confirm(User $user, string $challengeId, string $code): void
    {
        // $user بيتمرر كـ actor: مستحيل تأكد challenge بتاع يوزر تاني
        $this->otp->verify($challengeId, $code, TwoFactorPurpose::Confirmation, $user);

        // التأكيد على التوكن الحالي بس، فأي توكن تاني (أو جديد) لسه محتاج تأكيد
        $token = $user->currentAccessToken();

        if ($token instanceof \Illuminate\Database\Eloquent\Model) {
            $token->forceFill(['confirmed_at' => now()])->save();
        }
    }

    public function resend(User $user, string $challengeId, TwoFactorPurpose $purpose): TwoFactorChallenge
    {
        return $this->otp->resend($challengeId, $purpose, $user);
    }

    // --- إعدادات الـ 2FA (كلها محتاجة تأكيد) ---

    public function enable(User $user, TwoFactorChannel $channel): User
    {
        $this->assertConfirmed($user);
        $this->assertChannelAvailable($user, $channel);

        $user->update(['two_factor_enabled' => true, 'two_factor_channel' => $channel]);

        return $user;
    }

    public function disable(User $user): User
    {
        $this->assertConfirmed($user);

        $user->update(['two_factor_enabled' => false, 'two_factor_channel' => null]);

        return $user;
    }

    public function changeChannel(User $user, TwoFactorChannel $channel): User
    {
        $this->assertConfirmed($user);

        if (! $user->two_factor_enabled) {
            throw new ConflictException('Two-factor authentication is not enabled.', 'two_factor_disabled');
        }

        $this->assertChannelAvailable($user, $channel);

        $user->update(['two_factor_channel' => $channel]);

        return $user;
    }

    // --- التليفون ---

    // الرقم الجديد مش بيتحفظ على اليوزر غير بعد ما كوده يتأكد
    public function startPhoneChange(User $user, string $phone): TwoFactorChallenge
    {
        $this->assertConfirmed($user);

        return $this->otp->issue($user, TwoFactorPurpose::Phone, TwoFactorChannel::Sms, $phone);
    }

    public function verifyPhone(User $user, string $challengeId, string $code): User
    {
        $challenge = $this->otp->verify($challengeId, $code, TwoFactorPurpose::Phone, $user);

        $user->update(['phone' => $challenge->destination, 'phone_verified_at' => now()]);

        return $user;
    }

    private function assertConfirmed(User $user): void
    {
        $confirmedAt = data_get($user->currentAccessToken(), 'confirmed_at');

        if (! $confirmedAt
            || Carbon::parse($confirmedAt)->lt(now()->subMinutes(config('two_factor.confirmation_ttl')))) {
            throw new ConfirmationRequiredException;
        }
    }

    // SMS مش بتتختار غير لرقم مؤكد (destinationFor بترجع null غير كده)
    private function assertChannelAvailable(User $user, TwoFactorChannel $channel): void
    {
        if ($channel->destinationFor($user) === null) {
            throw ValidationException::withMessages(['channel' => [__('two_factor.channel_unavailable')]]);
        }
    }
}
