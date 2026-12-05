<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
        // Section 8.1 : 5 essais de connexion par minute pour un même email depuis une même adresse IP.
        // (avant : 5 par minute pour toute l'adresse IP, même pour des comptes différents)
        RateLimiter::for('connexion', function (Request $request) {
            return Limit::perMinute(5)
                ->by(mb_strtolower((string) $request->input('email')).'|'.$request->ip())
                ->response(fn () => back()
                    ->withErrors(['email' => 'Trop de tentatives de connexion. Réessayez dans une minute.'])
                    ->onlyInput('email'));
        });
    }
}
