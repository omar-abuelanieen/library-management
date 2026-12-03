<?php
// app/Http/Controllers/AuthController.php
namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResendTwoFactorRequest;
use App\Http\Requests\Auth\VerifyTwoFactorRequest;
use App\Http\Resources\TwoFactorChallengeResource;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AuthService;
use App\Support\SignInResult;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AuthController extends Controller
{
    public function __construct(private AuthService $auth) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        [$user, $token] = $this->auth->register($request->validated());

        return $this->tokenResponse($user, $token, 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->auth->login($request->validated('email'), $request->validated('password'));

        return $this->signInResponse($result);
    }

    public function verifyTwoFactor(VerifyTwoFactorRequest $request): JsonResponse
    {
        $result = $this->auth->completeTwoFactor(
            $request->validated('challenge_id'),
            $request->validated('code'),
        );

        return $this->tokenResponse($result->user, $result->token);
    }

    public function resendTwoFactor(ResendTwoFactorRequest $request): JsonResponse
    {
        $challenge = $this->auth->resendTwoFactor($request->validated('challenge_id'));

        return response()->json(['data' => new TwoFactorChallengeResource($challenge)], 202);
    }

    public function logout(Request $request): Response
    {
        $this->auth->logout($request->user());

        return response()->noContent();
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    private function signInResponse(SignInResult $result): JsonResponse
    {
        if ($result->requiresTwoFactor()) {
            return response()->json(['data' => [
                'two_factor_required' => true,
                'challenge' => new TwoFactorChallengeResource($result->challenge),
            ]]);
        }

        return $this->tokenResponse($result->user, $result->token);
    }

    private function tokenResponse(User $user, string $token, int $status = 200): JsonResponse
    {
        return response()->json([
            'data' => ['user' => new UserResource($user), 'token' => $token],
        ], $status);
    }
}
