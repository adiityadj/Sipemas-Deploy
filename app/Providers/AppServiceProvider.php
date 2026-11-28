<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if ($this->app->isLocal() && parse_url((string) config('app.url'), PHP_URL_SCHEME) === 'http') {
            return;
        }

        URL::forceScheme('https');
    }
}
