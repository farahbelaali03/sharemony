<?php

namespace App\Services;

use App\Mail\NouvelleDemande;
use App\Models\Notification;
use App\Models\Reservation;
use Illuminate\Support\Facades\Mail;

class Agent
{
    public function notifierDemande(Reservation $reservation): void
    {
        $partenaire = $reservation->objet->partenaire;

        Notification::create([
            'id_utilisateur' => $partenaire->id,
            'message' => 'Nouvelle demande pour « '.$reservation->objet->titre.' ».',
            'lien' => '/Reservations/demandes',
        ]);

        Mail::to($partenaire->email)->send(new NouvelleDemande($reservation));
    }
}
