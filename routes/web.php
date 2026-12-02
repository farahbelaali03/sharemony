<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AccueilController;
use App\Http\Controllers\RechercheController;


Route::get('/', [AccueilController::class, 'index'])->name('accueil');
Route::get('/Recherche', [RechercheController::class, 'index'])->name('recherche');
Route::get('/Recherche/filtrer', [RechercheController::class, 'filtrer'])->name('recherche.filtrer');
    