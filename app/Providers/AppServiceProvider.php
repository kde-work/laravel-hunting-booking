<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Application\Hunting\CreateBookingService;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Регистрация Application Service в контейнер
        $this->app->singleton(CreateBookingService::class, function ($app) {
            return new CreateBookingService();
        });
    }

    public function boot(): void
    {
        //
    }
}
