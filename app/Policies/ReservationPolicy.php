<?php

namespace App\Policies;

use App\Models\Reservation;
use App\Models\Utilisateur;

class ReservationPolicy
{
    public function repondre(Utilisateur $utilisateur, Reservation $reservation): bool
    {
        return $utilisateur->estPartenaire()
            && (int) $reservation->objet->id_partenaire === (int) $utilisateur->id
            && $reservation->statut === 'en_attente';
    }
}
