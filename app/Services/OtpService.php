<?php
// app/Services/OtpService.php
namespace App\Services;

use App\Enums\TwoFactorChannel;
use App\Enums\TwoFactorPurpose;
use App\Events\TwoFactorCodeIssued;
use App\Models\TwoFactorChallenge;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OtpService
{
    // إصدار challenge جديد وإرسال الكود
    public function issue(User $user, TwoFactorPurpose $purpose, TwoFactorChannel $channel, string $destination): TwoFactorChallenge
    {
        return DB::transaction(function () use ($user, $purpose, $channel, $destination) {
            // challenge واحد حي لكل (يوزر + غرض): الجديد بيحل محل القديم
            TwoFactorChallenge::where('user_id', $user->id)
                ->where('purpose', $purpose->value)
                ->whereNull('consumed_at')
                ->delete();

            $code = $this->generateCode();

            $challenge = TwoFactorChallenge::create([
                'user_id' => $user->id,
                'purpose' => $purpose,
                'channel' => $channel,
                'destination' => $destination,
                'code_hash' => $this->hash($code),
                'expires_at' => now()->addMinutes(config('two_factor.code_ttl')),
            ]);

            event(new TwoFactorCodeIssued($challenge->id, $code, $channel, $destination, $user->locale));

            return $challenge;
        });
    }

    // كود جديد على نفس الـ challenge، والقديم بيبطل
    public function resend(string $challengeId, TwoFactorPurpose $purpose, ?User $actor = null): TwoFactorChallenge
    {
        $challenge = DB::transaction(function () use ($challengeId, $purpose, $actor) {
            $challenge = $this->find($challengeId, $purpose, $actor);

            if (! $challenge
                || $challenge->consumed_at
                || $challenge->attempts >= config('two_factor.max_attempts')
                || $challenge->created_at->lt(now()->subMinutes(config('two_factor.challenge_ttl')))) {
                return null;
            }

            $code = $this->generateCode();

            // attempts مش بتتصفّر: المحاولات الغلط بتتحسب على الـ challenge كله
            $challenge->update([
                'code_hash' => $this->hash($code),
                'expires_at' => now()->addMinutes(config('two_factor.code_ttl')),
            ]);

            event(new TwoFactorCodeIssued(
                $challenge->id, $code, $challenge->channel, $challenge->destination, $challenge->user->locale,
            ));

            return $challenge;
        });

        return $challenge ?? throw $this->invalid();
    }

    // التحقق من الكود. بيرجّع الـ challenge لو صح، وبيرمي نفس الخطأ في أي حالة فشل
    public function verify(string $challengeId, string $code, TwoFactorPurpose $purpose, ?User $actor = null): TwoFactorChallenge
    {
        $challenge = DB::transaction(function () use ($challengeId, $code, $purpose, $actor) {
            $challenge = $this->find($challengeId, $purpose, $actor);

            if (! $challenge
                || $challenge->consumed_at
                || $challenge->expires_at->isPast()
                || $challenge->attempts >= config('two_factor.max_attempts')) {
                return null;
            }

            if (! hash_equals($challenge->code_hash, $this->hash($code))) {
                $challenge->increment('attempts');

                return null;
            }

            $challenge->update(['consumed_at' => now()]);

            return $challenge;
        });

        return $challenge ?? throw $this->invalid();
    }

    private function find(string $id, TwoFactorPurpose $purpose, ?User $actor): ?TwoFactorChallenge
    {
        return TwoFactorChallenge::query()
            ->whereKey($id)
            ->where('purpose', $purpose->value)
            ->when($actor, fn ($query) => $query->where('user_id', $actor->id))
            ->lockForUpdate()
            ->first();
    }

    private function generateCode(): string
    {
        $length = config('two_factor.code_length');

        return str_pad((string) random_int(0, 10 ** $length - 1), $length, '0', STR_PAD_LEFT);
    }

    private function hash(string $code): string
    {
        return hash_hmac('sha256', $code, config('app.key'));
    }

    private function invalid(): ValidationException
    {
        return ValidationException::withMessages(['code' => [__('two_factor.invalid_code')]]);
    }
public function issueOnUserChannel(User $user, TwoFactorPurpose $purpose): TwoFactorChallenge
{
    $channel = $user->two_factor_enabled
        ? ($user->two_factor_channel ?? TwoFactorChannel::Email)
        : TwoFactorChannel::Email;

    $destination = $channel->destinationFor($user);

    if ($destination === null) {
        $channel = TwoFactorChannel::Email;
        $destination = $user->email;
    }

    return $this->issue($user, $purpose, $channel, $destination);
}
}
