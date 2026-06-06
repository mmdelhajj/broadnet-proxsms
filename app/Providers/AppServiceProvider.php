<?php

namespace App\Providers;

use App\Services\Sms\GatewayManager;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Single registries so runtime driver registrations persist.
        $this->app->singleton(GatewayManager::class);
        $this->app->singleton(\App\Services\Payments\PaymentManager::class);
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // API rate limit: 60 req/min per token or IP.
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(60)
            ->by($request->user()?->id ?: $request->ip()));

        // Make app-wide settings available to every Blade view as $settings.
        View::composer('*', function ($view) {
            if (! app()->runningInConsole()) {
                $view->with('appSettings', \App\Models\Setting::allSettings());
            }
        });
    }
}
