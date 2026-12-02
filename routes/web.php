<?php

use App\Http\Controllers\ObjetsController;
use App\Http\Controllers\PhotosController;
use App\Http\Controllers\PremiumController;
use App\Models\Categorie;
use App\Models\Utilisateur;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// --- Annonces et premium (Farah) ---
Route::middleware('auth')->group(function () {
    Route::get('/Objets/ajouter', [ObjetsController::class, 'afficherAjout'])->name('objets.ajouter');
    Route::post('/Objets/ajouter', [ObjetsController::class, 'ajouter']);
    Route::get('/Objets/mesAnnonces', [ObjetsController::class, 'mesAnnonces'])->name('objets.mesAnnonces');
    Route::get('/Objets/modifier/{objet}', [ObjetsController::class, 'afficherModification'])->name('objets.modifier');
    Route::post('/Objets/modifier/{objet}', [ObjetsController::class, 'modifier']);
    Route::post('/Objets/archiver/{objet}', [ObjetsController::class, 'archiver'])->name('objets.archiver');
    Route::get('/Objets/premium/{objet}', [PremiumController::class, 'afficher'])->name('objets.premium');
    Route::post('/Objets/premium/{objet}', [PremiumController::class, 'activer']);
});

Route::get('/Photos/{photo}', [PhotosController::class, 'afficher'])->name('photos.afficher');

// TEMPORAIRE : connexion de test en attendant la page de connexion d'Amal.
// A SUPPRIMER quand la connexion d'Amal sera dans develop (marche seulement en local).
if (app()->environment('local')) {
    Route::get('/test/connexion', function () {
        foreach (['Cordes', 'Vents', 'Percussions', 'Claviers', 'Instruments traditionnels', 'Sonorisation et DJ'] as $nom) {
            Categorie::firstOrCreate(['nom' => $nom]);
        }

        $partenaire = Utilisateur::firstOrCreate(
            ['email' => 'partenaire.test@sharemony.ma'],
            ['mot_de_passe' => 'test1234', 'role' => 'partenaire', 'surnom' => 'farah_test', 'ville' => 'Tétouan']
        );

        Auth::login($partenaire);

        return redirect('/Objets/ajouter');
    });
}
