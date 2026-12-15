<?php

namespace App\Mail;

use App\Models\Reservation;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

// email au client dont la réservation est annulée parce que l'annonce a été retirée
class AnnonceIndisponible extends Mailable
{
    public function __construct(public Reservation $reservation, public string $lienSimilaires)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Sharemony : votre réservation est annulée');
    }

    public function content(): Content
    {
        $titre = e($this->reservation->objet->titre);
        $dates = $this->reservation->date_debut->format('d/m/Y').' au '.$this->reservation->date_fin->format('d/m/Y');
        $lien = e($this->lienSimilaires);

        $surnom = e($this->reservation->client->surnom);

        return new Content(htmlString: "<p>Bonjour {$surnom},</p>"
            ."<p>Nous sommes désolés, votre réservation de « {$titre} » du {$dates} "
            .'a été annulée car l’annonce n’est plus disponible.</p>'
            ."<p>Vous pouvez trouver un instrument proche ici : <a href=\"{$lien}\">annonces similaires</a>.</p>");
    }
}
