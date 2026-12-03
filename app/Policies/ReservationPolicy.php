<?php

namespace App\Policies;

use App\Models\Reservation;
use App\Models\Utilisateur;

class ReservationPolicy
{
    public function repondre(Utilisateur $utilisateur, Reservation $reservation): bool
    {
        return $utilisateur->possede($reservation->objet)
            && $reservation->statut === 'en_attente';
    }
}