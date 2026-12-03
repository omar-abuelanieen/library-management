<?php

namespace App\Http\Middleware;

use App\Enums\Locale;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $this->resolve($request);

        app()->setLocale($locale);

        $response = $next($request);
        $response->headers->set('Content-Language', $locale);

        return $response;
    }

    private function resolve(Request $request): string
    {
        // 1) الـ preference المخزن (user('sanctum') بيجيب اليوزر من التوكن حتى قبل middleware الـ auth)
        $stored = Locale::tryFrom((string) $request->user('sanctum')?->locale);

        if ($stored) {
            return $stored->value;
        }

        // 2) هيدر Accept-Language. القايمة اللي بنبعتها بتبدأ بالافتراضي،
        // لأن Symfony بيرجّع أول عنصر فيها لو مفيش هيدر أو مفيش تطابق (وده ترتيب 3)
        $default = config('app.locale');
        $supported = [$default, ...array_diff(Locale::codes(), [$default])];

        return $request->getPreferredLanguage($supported) ?? $default;
    }
}
