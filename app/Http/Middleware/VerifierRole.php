<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifierRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $utilisateur = $request->user();

        if (! $utilisateur || ! $utilisateur->actif || ! in_array($utilisateur->role, $roles, true)) {
            abort(403);
        }

        return $next($request);
    }
}
