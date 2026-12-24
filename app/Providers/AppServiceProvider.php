<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // 5 login attempts a minute for each email / mobile number from one IP address
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(5)
            ->by(strtolower(trim((string) $request->input('email'))) . '|' . $request->ip())
            ->response(fn () => back()
                ->withErrors(['email' => 'Too many login attempts. Please wait one minute and try again.'])
                ->onlyInput('email')));

        Gate::before(function ($user, $ability) {
            if ($user->hasRole('Super Admin')) {
                return true;
            }

            // The TCO role always has the Collection Approval tab (no database change needed)
            return $ability === 'collections.verify' && $user->hasRole('TCO') ? true : null;
        });
    }
}
