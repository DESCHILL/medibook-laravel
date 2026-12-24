<?php

namespace App\Providers;

use App\Repositories\auth_repository;
use App\Services\auth_service;
use App\Services\environment_validator;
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
        if (!$this->app->runningInConsole()) {
            environment_validator::validate((string)config('medibook.jwt_secret'),(string)config('medibook.app_origin'),(bool)config('medibook.cookie_secure'),(string)config('app.env'));
        }
    }
}
