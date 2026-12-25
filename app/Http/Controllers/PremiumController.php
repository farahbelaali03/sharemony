<?php

namespace App\Http\Controllers;

use App\Models\Objet;
use App\Models\Premium;
use App\Services\Caisse;
use Illuminate\Http\Request;

class PremiumController extends Controller
{
    // durée en jours => prix en DH
    private const PRIX = [7 => 29, 15 => 49, 30 => 89];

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
            'prix' => self::PRIX,
        ]);
    }

    // EF-08, RG-12 : payer l'option premium (activée ou prolongée dès que le paiement est confirmé)
    public function payer(Request $request, Objet $objet, Caisse $caisse)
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

        $duree = (int) $request->duree;

        $adresse = $caisse->ouvrir([
            'id_utilisateur' => auth()->id(),
            'id_objet' => $objet->id,
            'type' => 'premium',
            'duree_jours' => $duree,
            'montant' => self::PRIX[$duree], // jamais le prix envoyé par le navigateur
        ]);

        return $adresse
            ? redirect()->away($adresse)
            : back()->with('erreur', 'Le paiement en ligne est indisponible pour le moment. Réessayez plus tard.');
    }
}
