<?php

namespace App\Mail;

use App\Models\Reservation;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NouvelleDemande extends Mailable
{
    use SerializesModels;

    public function __construct(public Reservation $reservation) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Sharemony : nouvelle demande de réservation');
    }

    public function content(): Content
    {
        $objet = e($this->reservation->objet->titre);
        $debut = $this->reservation->date_debut->format('d/m/Y');
        $fin = $this->reservation->date_fin->format('d/m/Y');

        return new Content(
            htmlString: "<p>Une nouvelle demande concerne « {$objet} » du {$debut} au {$fin}. "
                .'Connectez-vous à Sharemony pour la traiter.</p>'
        );
    }
}
