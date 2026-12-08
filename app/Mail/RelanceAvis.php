<?php

namespace App\Mail;

use App\Models\Reservation;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

// Rappel envoyé 3 jours puis 6 jours après la fin de la location (EF-25)
class RelanceAvis extends Mailable
{
    public function __construct(public Reservation $reservation)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Sharemony : donnez votre avis');
    }

    public function content(): Content
    {
        $titre = e($this->reservation->objet->titre);
        $dates = $this->reservation->date_debut->format('d/m/Y').' au '.$this->reservation->date_fin->format('d/m/Y');
        $lien = url('/Avis/evaluer/'.$this->reservation->id);

        $html = "<p>Votre location de « {$titre} » du {$dates} est terminée.</p>"
            .'<p>Vous n\'avez pas encore donné votre avis. Cela ne prend qu\'une minute :</p>'
            .'<p><a href="'.$lien.'">Donner mon avis</a></p>'
            .'<p>Sans réponse une semaine après la fin de la location, l\'avis de l\'autre personne sera publié.</p>';

        return new Content(htmlString: $html);
    }
}
