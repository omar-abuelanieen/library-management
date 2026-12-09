<?php
namespace App\Http\Controllers;

use App\Enums\TwoFactorChannel;
use App\Enums\TwoFactorPurpose;
use App\Http\Requests\Auth\PhoneRequest;
use App\Http\Requests\Auth\ResendChallengeRequest;
use App\Http\Requests\Auth\TwoFactorChannelRequest;
use App\Http\Requests\Auth\VerifyTwoFactorRequest;
use App\Http\Resources\TwoFactorChallengeResource;
use App\Http\Resources\TwoFactorSettingsResource;
use App\Models\TwoFactorChallenge;
use App\Services\TwoFactorSettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class TwoFactorSettingsController extends Controller
{
    public function __construct(private TwoFactorSettingsService $settings) {}

    public function show(Request $request): TwoFactorSettingsResource
    {
        return new TwoFactorSettingsResource($request->user());
    }

    public function requestConfirmation(Request $request): JsonResponse
    {
        return $this->challengeResponse($this->settings->requestConfirmation($request->user()));
    }

    public function confirm(VerifyTwoFactorRequest $request): Response
    {
        $this->settings->confirm(
            $request->user(),
            $request->validated('challenge_id'),
            $request->validated('code'),
        );

        return response()->noContent();
    }

    public function resend(ResendChallengeRequest $request): JsonResponse
    {
        $challenge = $this->settings->resend(
            $request->user(),
            $request->validated('challenge_id'),
            TwoFactorPurpose::from($request->validated('purpose')),
        );

        return $this->challengeResponse($challenge);
    }

    public function enable(TwoFactorChannelRequest $request): TwoFactorSettingsResource
    {
        $user = $this->settings->enable($request->user(), TwoFactorChannel::from($request->validated('channel')));

        return new TwoFactorSettingsResource($user);
    }

    public function disable(Request $request): TwoFactorSettingsResource
    {
        return new TwoFactorSettingsResource($this->settings->disable($request->user()));
    }

    public function changeChannel(TwoFactorChannelRequest $request): TwoFactorSettingsResource
    {
        $user = $this->settings->changeChannel($request->user(), TwoFactorChannel::from($request->validated('channel')));

        return new TwoFactorSettingsResource($user);
    }

    public function startPhone(PhoneRequest $request): JsonResponse
    {
        return $this->challengeResponse(
            $this->settings->startPhoneChange($request->user(), $request->validated('phone')),
        );
    }

    public function verifyPhone(VerifyTwoFactorRequest $request): TwoFactorSettingsResource
    {
        $user = $this->settings->verifyPhone(
            $request->user(),
            $request->validated('challenge_id'),
            $request->validated('code'),
        );

        return new TwoFactorSettingsResource($user);
    }

    private function challengeResponse(TwoFactorChallenge $challenge): JsonResponse
    {
        return response()->json(['data' => new TwoFactorChallengeResource($challenge)], 202);
    }
}
