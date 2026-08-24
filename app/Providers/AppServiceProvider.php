<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use App\Contracts\SmsProviderInterface;
use App\Services\DevelopmentSmsProvider;
use App\Services\ProductionSmsProvider;
use App\Services\BeemSmsProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(SmsProviderInterface::class, function ($app) {
            return match (config('sms.driver', config('sms.default'))) {
                'log' => $app->make(DevelopmentSmsProvider::class),
                'production' => $app->make(ProductionSmsProvider::class),
                'beem' => $app->make(BeemSmsProvider::class),
                default => throw new \RuntimeException('SMS driver haijawekwa: '.config('sms.driver', config('sms.default'))),
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('login', fn ($request) => Limit::perMinute(10)->by($request->ip().'|'.$request->input('email')));
        RateLimiter::for('register', fn ($request) => Limit::perMinute(5)->by($request->ip()));
        RateLimiter::for('otp-send', fn ($request) => Limit::perMinute(3)->by($request->user()->id));
        RateLimiter::for('identity-submit', fn ($request) => Limit::perHour(3)->by($request->user()->id));
        RateLimiter::for('address-register', fn ($request) => Limit::perMinute(20)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('public-address', fn ($request) => Limit::perMinute(120)->by($request->ip()));
        RateLimiter::for('health', fn ($request) => Limit::perMinute(60)->by($request->ip()));
    }
}
