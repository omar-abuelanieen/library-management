<?php
// app/Support/ApiError.php
namespace App\Support;

use App\Exceptions\ConflictException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use App\Exceptions\ConfirmationRequiredException;
use App\Exceptions\NotEligibleException;


use Throwable;

class ApiError
{
    public static function response(string $code, string $message, int $status, array $details = []): JsonResponse
    {
        return response()->json([
            'error' => array_filter([
                'code' => $code,
                'message' => $message,
                'details' => $details ?: null,
            ]),
        ], $status);
    }

    public static function fromThrowable(Throwable $e): ?JsonResponse
    {
        return match (true) {
            $e instanceof ValidationException => self::response('validation_failed', $e->getMessage(), 422, $e->errors()),
            $e instanceof AuthenticationException => self::response('unauthenticated', 'Unauthenticated.', 401),
            $e instanceof ConflictException => self::response($e->errorCode, $e->getMessage(), 409),
            $e instanceof AccessDeniedHttpException => self::response('forbidden', 'This action is unauthorized.', 403),
            $e instanceof NotFoundHttpException => self::response('not_found', 'Resource not found.', 404),
            $e instanceof TooManyRequestsHttpException => self::response('too_many_requests', 'Too many requests.', 429),
            $e instanceof HttpExceptionInterface => self::response('http_error', $e->getMessage() ?: 'Error', $e->getStatusCode()),
            $e instanceof ConfirmationRequiredException => self::response('confirmation_required', $e->getMessage(), 403),
            default => config('app.debug') ? null : self::response('server_error', 'Server error.', 500),
            $e instanceof NotEligibleException => self::response('not_eligible', $e->getMessage(), 403, ['reasons' => $e->details()]),
            $e instanceof NotFoundHttpException => self::response(
    'not_found',
    'Resource not found.',
    404,
    config('app.debug') && $e->getPrevious() ? ['debug' => $e->getPrevious()->getMessage()] : [],
),
        };
    }
}


