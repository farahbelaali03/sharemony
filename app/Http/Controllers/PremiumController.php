<?php

namespace App\Http\Controllers;

use App\Models\Objet;
use App\Models\Premium;
use Illuminate\Http\Request;

class PremiumController extends Controller
{
    // EF-08 : page premium avec les durées 7, 15 et 30 jours
    public function afficher(Objet $objet)
    {
        // RG-13 : seulement le propriétaire de l'annonce
        abort_if($objet->id_partenaire != auth()->id(), 403);

        // RG-12 : pas de premium sur une annonce archivée ou retirée
        if ($objet->statut !== 'active') {
            return redirect('/Objets/mesAnnonces')->with('erreur', 'Le premium n\'est possible que sur une annonce active.');
        }

        return view('objets.premium', [
            'objet' => $objet->load('photos'),
            'enCours' => Premium::enCours($objet),
            'demande' => $objet->demandePremiumEnAttente,
        ]);
    }

    // EF-08, RG-12 : demander l'option premium (activée ou prolongée quand l'administration l'accepte)
    public function demander(Request $request, Objet $objet)
    {
        abort_if($objet->id_partenaire != auth()->id(), 403);

        if ($objet->statut !== 'active') {
            return redirect('/Objets/mesAnnonces')->with('erreur', 'Le premium n\'est possible que sur une annonce active.');
        }

        $request->validate([
            'duree' => ['required', 'integer', 'in:7,15,30'],
        ], [
            'duree.required' => 'Choisissez une durée.',
            'duree.integer' => 'La durée doit être de 7, 15 ou 30 jours.',
            'duree.in' => 'La durée doit être de 7, 15 ou 30 jours.',
        ]);

        // une seule demande en attente par annonce
        if ($objet->demandePremiumEnAttente) {
            return redirect('/Objets/mesAnnonces')
                ->with('erreur', 'Une demande premium est déjà en attente pour « '.$objet->titre.' ».');
        }

        $objet->demandePremiumEnAttente()->create(['duree_jours' => (int) $request->duree]);

        return redirect('/Objets/mesAnnonces')
            ->with('succes', 'Demande premium envoyée pour « '.$objet->titre.' ». Elle sera activée dès sa validation par l\'administration.');
    }
}
