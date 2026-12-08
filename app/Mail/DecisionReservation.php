<?php

namespace App\Mail;

use App\Models\Reservation;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class DecisionReservation extends Mailable
{
    public function __construct(public Reservation $reservation, public bool $acceptee)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->acceptee
            ? 'Sharemony : votre demande est acceptée'
            : 'Sharemony : votre demande est refusée');
    }

    public function content(): Content
    {
        $titre = e($this->reservation->objet->titre);
        $dates = $this->reservation->date_debut->format('d/m/Y').' au '.$this->reservation->date_fin->format('d/m/Y');
        $decision = $this->acceptee ? 'acceptée' : 'refusée';

        $html = "<p>Votre demande pour « {$titre} » du {$dates} a été {$decision}.</p>";

        // RG-06 : le téléphone du propriétaire n'est donné qu'après acceptation
        if ($this->acceptee) {
            $p = $this->reservation->objet->partenaire;
            $html .= '<p>Coordonnées du propriétaire : '.e(trim($p->prenom.' '.$p->nom)).' · '.e($p->telephone).'</p>'
                .'<p>Vous pouvez le contacter pour organiser la remise de l’instrument.</p>';
        }

        return new Content(htmlString: $html);
    }
}