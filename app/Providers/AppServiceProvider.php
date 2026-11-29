<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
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
        if (! app()->runningInConsole()) {
            $host = request()->getHost();
            $isLocalIp = in_array($host, ['localhost', '127.0.0.1'], true)
                || filter_var($host, FILTER_VALIDATE_IP) !== false;

            if (
                request()->header('x-forwarded-proto') === 'https'
                || (! $isLocalIp && ! str_ends_with($host, '.test') && ! str_ends_with($host, '.local'))
            ) {
                URL::forceScheme('https');
            }
        }
    }
}
