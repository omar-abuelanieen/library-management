<?php

use App\Support\ApiError;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\SetLocale;

use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
   ->withMiddleware(function (Middleware $middleware) {
    $middleware->api(append: [SetLocale::class]);
})
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*'));

        $exceptions->render(fn (Throwable $e, Request $request) =>
            $request->is('api/*') ? ApiError::fromThrowable($e) : null);
            $exceptions->render(function (\DomainException $e, \Illuminate\Http\Request $request) {
    if ($request->is('api/*')) {
        return response()->json(['message' => $e->getMessage()], 422);
    }
});
    })
    ->create();
