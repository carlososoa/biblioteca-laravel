<?php

namespace App\Providers;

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
        //
        \Illuminate\Support\Facades\URL::forceScheme('https');
    
    // Permite el header de ngrok
    $this->app['request']->server->set(
        'HTTPS', $this->app['request']->header('X-Forwarded-Proto') === 'https'
    );
    }
}
