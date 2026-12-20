<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
  use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\RateLimiter;
use App\Notifications\Channels\SmsLogChannel;
use Illuminate\Support\Facades\Notification;
use App\Events\PasswordResetRequested;
use App\Listeners\SendPasswordResetNotification;
use Illuminate\Support\Facades\Event;
use App\Payments\Gateways\CashGateway;
use App\Payments\Gateways\FakeGateway;
use App\Payments\PaymentGatewayManager;
use App\Payments\Gateways\PaymobGateway;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
  public function register(): void
{
  $this->app->singleton(CashGateway::class);
$this->app->singleton(FakeGateway::class);
$this->app->tag([CashGateway::class, FakeGateway::class], 'payment.gateways');
$this->app->singleton(PaymobGateway::class);

$this->app->singleton(PaymentGatewayManager::class, function ($app) {
    $card = config('payments.card_gateway') === 'paymob'
        ? $app->make(PaymobGateway::class)
        : $app->make(FakeGateway::class);

    return new PaymentGatewayManager([$app->make(CashGateway::class), $card]);
});
}

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('login', fn (Request $request) =>
            Limit::perMinute(5)->by(strtolower((string) $request->input('email')).'|'.$request->ip()));

        RateLimiter::for('register', fn (Request $request) =>
            Limit::perMinute(10)->by($request->ip()));


            // الـ Super Admin بيعدّي كل الـ permission checks (مش الـ business rules)
Gate::before(fn (User $user) => $user->hasRole(Role::SuperAdmin->value) ? true : null);

// الـ {staff} في الـ route بيجيب موظفين بس. لو الـ id بتاع member يرجع 404
Route::bind('staff', fn (string $id) => User::role([
    Role::SuperAdmin->value, Role::Admin->value, Role::Librarian->value,
])->findOrFail($id));
RateLimiter::for('password-forgot', fn (Request $request) =>
    Limit::perMinute(3)->by(strtolower((string) $request->input('email')).'|'.$request->ip()));

RateLimiter::for('password-reset', fn (Request $request) =>
    Limit::perMinute(5)->by(strtolower((string) $request->input('email')).'|'.$request->ip()));
    RateLimiter::for('two-factor-verify', fn (Request $request) =>
    Limit::perMinute(10)->by((string) $request->input('challenge_id').'|'.$request->ip()));

RateLimiter::for('two-factor-resend', fn (Request $request) =>
    Limit::perMinute(3)->by((string) $request->input('challenge_id').'|'.$request->ip()));
        Notification::extend('sms', fn ($app) => $app->make(SmsLogChannel::class));

        RateLimiter::for('two-factor-issue', fn (Request $request) =>
    Limit::perMinute(3)->by((string) ($request->user()?->id ?? $request->ip())));
    }

}
