<?php

namespace App\Http\Controllers;

use App\Models\Avis;
use App\Models\Objet;
use App\Models\Reservation;
use App\Models\Utilisateur;

class MembresController extends Controller
{
    /**
     * EF-09 : profil public d'un propriétaire, visible par tout le monde.
     * On montre seulement le surnom, la ville, la note et les annonces (jamais email, téléphone, adresse).
     */
    public function profil(Utilisateur $utilisateur)
    {
        // compte désactivé ou administrateur : pas de profil public
        abort_unless($utilisateur->estMembre() && $utilisateur->actif, 404);

        // annonces en ligne de ce membre (mêmes règles que la recherche)
        $objets = Objet::query()
            ->avecNotes()
            ->with(['photos', 'partenaire'])
            ->visibles()
            ->where('objet.id_partenaire', $utilisateur->id)
            ->orderByDesc('objet.date_creation')
            ->get();

        // avis publiés laissés par les clients sur ses objets (RG-09, RG-10)
        $avisRecus = Avis::query()
            ->where('publie', true)
            ->where('type', 'client_vers_partenaire')
            ->whereHas('reservation.objet', fn ($q) => $q->where('id_partenaire', $utilisateur->id));

        $nombreAvis = (clone $avisRecus)->count();
        $note = $nombreAvis > 0 ? (float) (clone $avisRecus)->avg('note_sympathie') : null;
        $derniersAvis = (clone $avisRecus)->with(['auteur', 'reservation.objet'])
            ->latest('date_avis')
            ->limit(5)
            ->get();

        // nombre de locations terminées sur ses objets
        $locations = Reservation::where('statut', 'terminee')
            ->whereHas('objet', fn ($q) => $q->where('id_partenaire', $utilisateur->id))
            ->count();

        return view('membres.profil', [
            'membre' => $utilisateur,
            'objets' => $objets,
            'note' => $note,
            'nombreAvis' => $nombreAvis,
            'avis' => $derniersAvis,
            'locations' => $locations,
        ]);
    }
}
