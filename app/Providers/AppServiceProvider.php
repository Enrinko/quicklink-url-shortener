<?php

namespace App\Providers;

use App\Services\ShortCodeGenerator;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(
            ShortCodeGenerator::class,
            fn (): ShortCodeGenerator => new ShortCodeGenerator((int) config('shortlink.code_length')),
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Turns any accidental N+1 into a hard failure everywhere except prod.
        Model::preventLazyLoading(! $this->app->isProduction());

        RateLimiter::for('auth', function (Request $request): Limit {
            return Limit::perMinute(10)->by($request->ip());
        });
    }
}
