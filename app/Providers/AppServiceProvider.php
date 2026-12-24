<?php

namespace App\Providers;

use App\Repositories\auth_repository;
use App\Services\auth_service;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(auth_service::class, fn () => new auth_service(
            new auth_repository,
            (string) config('medibook.jwt_secret'),
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
