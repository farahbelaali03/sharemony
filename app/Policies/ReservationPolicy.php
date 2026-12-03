<?php

namespace App\Policies;

use App\Models\Reservation;
use App\Models\Utilisateur;

class ReservationPolicy
{
    // RG-13 : seul le propriétaire répond, et seulement à une demande en attente
    // dont la date de début n'est pas encore passée
    public function repondre(Utilisateur $utilisateur, Reservation $reservation): bool
    {
        return $utilisateur->possede($reservation->objet)
            && $reservation->statut === 'en_attente'
            && $reservation->date_debut->gte(today());
    }
}
