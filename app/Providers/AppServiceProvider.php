<?php

namespace App\Providers;

use App\Models\User;
use App\Services\SystemStatusService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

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
        Gate::define('superadmin', fn (User $user): bool => (bool) $user->is_admin);

        View::composer(['layouts.master', 'master.nav'],fn ($view) => $view->with('servicesDown', app(SystemStatusService::class)->down()));
    }
}
