<?php

namespace App\Policies;

use App\Models\Avis;
use App\Models\Reservation;
use App\Models\Utilisateur;

class AvisPolicy
{
    /**
     * RG-08 : une seule personne par rôle (client ou propriétaire), un seul avis par réservation,
     * seulement quand la réservation est terminée, et pendant la semaine qui suit la fin (RG-09).
     * Appel : Gate::authorize('evaluer', [Avis::class, $reservation]).
     */
    public function evaluer(Utilisateur $utilisateur, Reservation $reservation): bool
    {
        $estClient = (int) $reservation->id_client === (int) $utilisateur->id;
        $estProprietaire = $utilisateur->possede($reservation->objet);

        return ($estClient || $estProprietaire)
            && $reservation->statut === 'terminee'
            && today()->lt(Avis::dateLimite($reservation))
            && ! Avis::where('id_reservation', $reservation->id)->where('id_auteur', $utilisateur->id)->exists();
    }
}
