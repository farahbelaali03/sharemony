<?php

use App\Http\Controllers\AbonnementsController;
use App\Http\Controllers\AccueilController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AvisController;
use App\Http\Controllers\ClientsController;
use App\Http\Controllers\MembresController;
use App\Http\Controllers\MessagesController;
use App\Http\Controllers\MotDePasseController;
use App\Http\Controllers\NotificationsController;
use App\Http\Controllers\ObjetsController;
use App\Http\Controllers\PaiementsController;
use App\Http\Controllers\PhotosController;
use App\Http\Controllers\PremiumController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\RechercheController;
use App\Http\Controllers\ReservationsController;
use App\Http\Controllers\UtilisateursController;
use Illuminate\Support\Facades\Route;

// --- Consultation et recherche (Souraya) ---
Route::get('/', [AccueilController::class, 'index'])->name('accueil');
Route::get('/Recherche', [RechercheController::class, 'index'])->name('recherche');
Route::get('/Recherche/filtrer', [RechercheController::class, 'filtrer'])->name('recherche.filtrer');
Route::get('/Annonces/{objet}', [RechercheController::class, 'voir'])->name('annonces.voir');
Route::get('/Membres/{utilisateur}', [MembresController::class, 'profil'])->name('membres.profil'); // profil public (Farah)

Route::middleware(['auth', 'role:membre'])->group(function () {
    Route::get('/Clients/{utilisateur}', [ClientsController::class, 'fiche'])->name('clients.fiche');
});

// --- Comptes (Amal) ---
Route::middleware('guest')->group(function () {
    Route::get('/Utilisateurs/inscription', [UtilisateursController::class, 'afficherInscription'])
        ->name('inscription');
    Route::post('/Utilisateurs/inscription', [UtilisateursController::class, 'inscription']);

    Route::get('/Utilisateurs/connexion', [UtilisateursController::class, 'afficherConnexion'])
        ->name('login');
    Route::post('/Utilisateurs/connexion', [UtilisateursController::class, 'connexion'])
        ->middleware('throttle:connexion'); // 5 essais par minute et par email (section 8.1)
    // B2 : code de connexion par email
    Route::get('/Utilisateurs/code', [UtilisateursController::class, 'afficherCode'])->name('code');
    Route::post('/Utilisateurs/code', [UtilisateursController::class, 'verifierCode'])->middleware('throttle:5,1');
    Route::post('/Utilisateurs/code/renvoyer', [UtilisateursController::class, 'renvoyerCode'])->middleware('throttle:3,1');
    Route::get('/Utilisateurs/motDePasseOublie', [MotDePasseController::class, 'afficherDemande'])
        ->name('password.request');
    Route::post('/Utilisateurs/motDePasseOublie', [MotDePasseController::class, 'envoyerLien'])
        ->middleware('throttle:3,1');
    Route::get('/Utilisateurs/reinitialiser/{token}', [MotDePasseController::class, 'afficherReinitialisation'])
        ->name('password.reset');
    Route::post('/Utilisateurs/reinitialiser', [MotDePasseController::class, 'reinitialiser']);
});

Route::post('/Utilisateurs/deconnexion', [UtilisateursController::class, 'deconnexion'])
    ->middleware('auth')
    ->name('logout');

// --- Profil (Souraya, EF-05) ---
Route::middleware('auth')->group(function () {
    Route::get('/Utilisateurs/profil', [ProfilController::class, 'afficher'])->name('profil');
    Route::post('/Utilisateurs/profil', [ProfilController::class, 'modifier']);
    Route::post('/Utilisateurs/profil/motDePasse', [ProfilController::class, 'changerMotDePasse']);
});

// --- Réservations (Amal) ---
Route::middleware(['auth', 'role:membre'])->group(function () {
    Route::get('/Reservations/reserver/{objet}', [ReservationsController::class, 'afficherReservation'])
        ->name('reservations.reserver');
    Route::post('/Reservations/reserver/{objet}', [ReservationsController::class, 'reserver']);
    Route::get('/Reservations/mesReservations', [ReservationsController::class, 'mesReservations'])
        ->name('reservations.mes');
    Route::post('/Reservations/annuler/{reservation}', [ReservationsController::class, 'annuler'])
        ->name('reservations.annuler');
});

Route::middleware(['auth', 'role:membre'])->group(function () {
    Route::get('/Reservations/demandes', [ReservationsController::class, 'demandes'])
        ->name('reservations.demandes');
    Route::post('/Reservations/accepter/{reservation}', [ReservationsController::class, 'accepter']);
    Route::post('/Reservations/refuser/{reservation}', [ReservationsController::class, 'refuser']);
});





// ------ --- ---  (Farah) ---
Route::middleware(['auth', 'role:membre'])->group(function () {
    Route::get('/Objets/ajouter', [ObjetsController::class, 'afficherAjout'])->name('objets.ajouter');
    Route::post('/Objets/ajouter', [ObjetsController::class, 'ajouter']);
    Route::get('/Objets/mesAnnonces', [ObjetsController::class, 'mesAnnonces'])->name('objets.mesAnnonces');
    Route::get('/Objets/modifier/{objet}', [ObjetsController::class, 'afficherModification'])->name('objets.modifier');
    Route::post('/Objets/modifier/{objet}', [ObjetsController::class, 'modifier']);
    Route::post('/Objets/archiver/{objet}', [ObjetsController::class, 'archiver'])->name('objets.archiver');
    Route::post('/Objets/republier/{objet}', [ObjetsController::class, 'republier'])->name('objets.republier');
    Route::get('/Objets/premium/{objet}', [PremiumController::class, 'afficher'])->name('objets.premium');
    Route::post('/Objets/premium/{objet}', [PremiumController::class, 'payer']);
});

// --- Paiement en ligne (Farah) ---
Route::middleware(['auth', 'role:membre'])->group(function () {
    Route::post('/Reservations/payer/{reservation}', [PaiementsController::class, 'payerReservation']);
    Route::get('/Paiements/retour', [PaiementsController::class, 'retour'])->name('paiements.retour');
    Route::get('/Paiements/annule/{paiement}', [PaiementsController::class, 'annule'])->name('paiements.annule');
});
Route::post('/Stripe/webhook', [PaiementsController::class, 'webhook'])->name('stripe.webhook'); // appelé par Stripe

Route::get('/Photos/{photo}', [PhotosController::class, 'afficher'])->name('photos.afficher');

// --- Administration (Farah) ---
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/Admin', [AdminController::class, 'index'])->name('admin');

    Route::get('/Admin/categories', [AdminController::class, 'categories'])->name('admin.categories');
    Route::post('/Admin/categories', [AdminController::class, 'ajouterCategorie']);
    Route::post('/Admin/categories/modifier/{categorie}', [AdminController::class, 'modifierCategorie']);
    Route::post('/Admin/categories/supprimer/{categorie}', [AdminController::class, 'supprimerCategorie']);

    Route::get('/Admin/utilisateurs', [AdminController::class, 'utilisateurs'])->name('admin.utilisateurs');
    Route::post('/Admin/utilisateurs/activer/{utilisateur}', [AdminController::class, 'activer']);

    Route::get('/Admin/objets', [AdminController::class, 'objets'])->name('admin.objets');
    Route::post('/Admin/objets/retirer/{objet}', [AdminController::class, 'retirer']);
    Route::post('/Admin/objets/remettre/{objet}', [AdminController::class, 'remettre']);

    Route::get('/Admin/paiements', [AdminController::class, 'paiements'])->name('admin.paiements');
    Route::post('/Admin/paiements/rembourser/{paiement}', [AdminController::class, 'rembourser']);
});






// --- Notifications (Chaimaa) ---
Route::middleware('auth')->group(function () {
    Route::get('/Notifications', [NotificationsController::class, 'index'])->name('notifications.index');
    Route::get('/Notifications/nonLues', [NotificationsController::class, 'nonLues'])
        ->name('notifications.nonLues');
    Route::post('/Notifications/lire/{notification}', [NotificationsController::class, 'lire'])
        ->name('notifications.lire');
    Route::post('/Notifications/toutLire', [NotificationsController::class, 'toutLire'])
        ->name('notifications.toutLire');
});

// --- Avis (Chaimaa) ---
Route::middleware(['auth', 'role:membre'])->group(function () {
    Route::get('/Avis/evaluer/{reservation}', [AvisController::class, 'afficher'])->name('avis.evaluer');
    Route::post('/Avis/evaluer/{reservation}', [AvisController::class, 'enregistrer']);
});

// --- Alertes (Chaimaa, EF-19) ---
Route::middleware(['auth', 'role:membre'])->group(function () {
    Route::get('/Abonnements', [AbonnementsController::class, 'index'])->name('abonnements.index');
    Route::post('/Abonnements', [AbonnementsController::class, 'ajouter']);
    Route::post('/Abonnements/supprimer/{abonnement}', [AbonnementsController::class, 'supprimer'])
        ->name('abonnements.supprimer');
});

// --- Messagerie (Chaimaa) ---
Route::middleware(['auth', 'role:membre'])->group(function () {
    Route::get('/Messages', [MessagesController::class, 'index'])->name('messages.index');
    Route::get('/Messages/{objet}/{utilisateur}', [MessagesController::class, 'conversation'])
        ->whereNumber(['objet', 'utilisateur'])->name('messages.conversation');
    Route::post('/Messages/{objet}/{utilisateur}', [MessagesController::class, 'envoyer'])
        ->whereNumber(['objet', 'utilisateur'])->middleware('throttle:20,1'); // 20 messages par minute au plus
    Route::get('/Messages/{objet}/{utilisateur}/nouveaux', [MessagesController::class, 'nouveaux'])
        ->whereNumber(['objet', 'utilisateur'])->name('messages.nouveaux'); // AJAX de messages.js
});

Route::view('/credits', 'credits')->name('credits');
