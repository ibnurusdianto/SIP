<?php

namespace App\Providers;

use App\Models\LendingSetting;
use App\Services\LendingService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(LendingService::class);
    }

    public function boot(): void
    {
        LendingSetting::saved(function (): void {
            if ($this->app->resolved(LendingService::class)) {
                $this->app->make(LendingService::class)->clearSettingsCache();
            }
        });

        LendingSetting::deleted(function (): void {
            if ($this->app->resolved(LendingService::class)) {
                $this->app->make(LendingService::class)->clearSettingsCache();
            }
        });

        RateLimiter::for('login', function (Request $request): Limit {
            return Limit::perMinute(30)->by($request->ip());
        });

        RateLimiter::for('register', function (Request $request): Limit {
            return Limit::perMinute(30)->by($request->ip());
        });
    }
}
