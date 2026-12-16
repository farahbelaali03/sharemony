<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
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
        // pagination aux couleurs du site (la vue par défaut de Laravel attend Tailwind, absent du projet)
        Paginator::defaultView('pagination.simple');

        // Section 8.1 : 5 essais de connexion par minute pour un même email depuis une même adresse IP.
        RateLimiter::for('connexion', function (Request $request) {
            return Limit::perMinute(5)
                ->by(mb_strtolower((string) $request->input('email')).'|'.$request->ip())
                ->response(fn () => back()
                    ->withErrors(['email' => 'Trop de tentatives de connexion. Réessayez dans une minute.'])
                    ->onlyInput('email'));
        });
    }
}
