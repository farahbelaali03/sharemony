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

    // RG-07 : seul le client annule, avant la date de début, si la demande n'est pas refusée ou annulée
    public function annuler(Utilisateur $utilisateur, Reservation $reservation): bool
    {
        return (int) $reservation->id_client === (int) $utilisateur->id
            && in_array($reservation->statut, ['en_attente', 'confirmee'], true)
            && $reservation->date_debut->gt(today());
    }

    // le client paie une location acceptée, pas encore payée et pas encore finie
    public function payer(Utilisateur $utilisateur, Reservation $reservation): bool
    {
        return (int) $reservation->id_client === (int) $utilisateur->id
            && $reservation->statut === 'confirmee'
            && $reservation->date_fin->gte(today())
            && $reservation->paiement === null;
    }
}
