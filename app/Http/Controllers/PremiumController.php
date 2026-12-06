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
            'enCours' => $this->premiumEnCours($objet),
        ]);
    }

    // EF-08, RG-12 : activer ou prolonger l'option premium
    public function activer(Request $request, Objet $objet)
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
        $premium = $this->premiumEnCours($objet);

        if ($premium) {
            // déjà premium : on ajoute la durée à la date de fin actuelle
            $premium->date_fin = $premium->date_fin->copy()->addDays($duree);
            $premium->duree_jours = min(255, $premium->duree_jours + $duree);
            $premium->save();
        } else {
            // pas encore premium : à partir d'aujourd'hui
            $premium = Premium::create([
                'id_objet' => $objet->id,
                'duree_jours' => $duree,
                'date_debut' => today(),
                'date_fin' => today()->addDays($duree),
                'actif' => true,
            ]);
        }

        return redirect('/Objets/mesAnnonces')
            ->with('succes', 'Premium activé pour « '.$objet->titre.' » jusqu\'au '.$premium->date_fin->format('d/m/Y').'.');
    }

    // option premium en cours (date de fin pas encore passée), ou null
    private function premiumEnCours(Objet $objet): ?Premium
    {
        return Premium::where('id_objet', $objet->id)
            ->where('actif', true)
            ->whereDate('date_fin', '>=', today())
            ->orderByDesc('date_fin')
            ->first();
    }
}
