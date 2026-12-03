<?php
// app/Http/Controllers/PasswordResetController.php
namespace App\Http\Controllers;

use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Services\PasswordResetService;
use Illuminate\Http\JsonResponse;

class PasswordResetController extends Controller
{
    public function __construct(private PasswordResetService $service) {}

    public function forgot(ForgotPasswordRequest $request): JsonResponse
    {
        $this->service->request($request->validated('email'));

        return response()->json(['data' => ['message' => __('password_reset.requested')]], 202);
    }

    public function reset(ResetPasswordRequest $request): JsonResponse
    {
        $this->service->reset($request->validated());

        return response()->json(['data' => ['message' => __('password_reset.done')]]);
    }
}
