<?php

use App\Http\Controllers\UtilisateursController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});
// --- Comptes (Amal) ---
Route::middleware('guest')->group(function () {
    Route::get('/Utilisateurs/inscription', [UtilisateursController::class, 'afficherInscription'])
        ->name('inscription');
    Route::post('/Utilisateurs/inscription', [UtilisateursController::class, 'inscription']);

    Route::get('/Utilisateurs/connexion', [UtilisateursController::class, 'afficherConnexion'])
        ->name('login');
    Route::post('/Utilisateurs/connexion', [UtilisateursController::class, 'connexion'])
        ->middleware('throttle:5,1'); // 5 essais par minute (section 8.1)
});

Route::post('/Utilisateurs/deconnexion', [UtilisateursController::class, 'deconnexion'])
    ->middleware('auth')
    ->name('logout');
