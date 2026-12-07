<?php

namespace App\Mail;

use App\Models\Reservation;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ReservationAnnulee extends Mailable
{
    public function __construct(public Reservation $reservation)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Sharemony : une réservation a été annulée');
    }

    public function content(): Content
    {
        $titre = e($this->reservation->objet->titre);
        $surnom = e($this->reservation->client->surnom);
        $dates = $this->reservation->date_debut->format('d/m/Y').' au '.$this->reservation->date_fin->format('d/m/Y');

        return new Content(htmlString: "<p>{$surnom} a annulé sa réservation de « {$titre} » du {$dates}. "
            .'Les dates sont de nouveau disponibles.</p>');
    }
}