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

        Mail::to($partenaire->email)->send(new NouvelleDemande($reservation));
    }
}
