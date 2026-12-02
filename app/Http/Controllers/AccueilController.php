<?php

namespace App\Http\Controllers;

use App\Models\Categorie;
use App\Models\Objet;

class AccueilController extends Controller
{
    /**
     * Accueil : barre de recherche, familles et annonces premium (EF-12, RG-09, RG-11).
     */
    public function index()
    {
        // Annonces actives dont l'option premium est active aujourd'hui.
        $premium = Objet::query()
            ->avecNotes()
            ->with(['photos', 'categorie', 'partenaire'])
            ->where('objet.statut', 'active')
            ->whereHas('premiums', function ($requete) {
                $requete->where('actif', true)
                    ->whereDate('date_debut', '<=', today())
                    ->whereDate('date_fin', '>=', today());
            })
            ->orderByDesc('objet.date_creation')
            ->limit(8)
            ->get();

        $categories = Categorie::query()
            ->withCount(['objets' => fn ($requete) => $requete->where('statut', 'active')])
            ->orderBy('nom')
            ->get();

        return view('accueil.index', compact('premium', 'categories'));
    }
}
