<?php

namespace App\Providers;

use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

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
        // auth.session dipakai route admin, tapi tidak otomatis ikut request /livewire/update.
        Livewire::addPersistentMiddleware([AuthenticateSession::class]);
    }
}
