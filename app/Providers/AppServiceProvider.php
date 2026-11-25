<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
<<<<<<< HEAD
use Illuminate\Pagination\Paginator;
=======
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636
use Illuminate\Support\Facades\Gate;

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
<<<<<<< HEAD
        Paginator::useBootstrapFive();

=======
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636
        Gate::before(function ($user, $ability) {
            return $user->hasRole('Super Admin') ? true : null;
        });
    }
<<<<<<< HEAD
}
=======
}
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636
