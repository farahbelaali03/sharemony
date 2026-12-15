<?php

namespace App\Mail;

use App\Models\Objet;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

// email au propriétaire quand l'admin retire son annonce
class AnnonceRetiree extends Mailable
{
    public function __construct(public Objet $objet, public string $raison, public int $nbAnnulees = 0)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Sharemony : votre annonce a été retirée');
    }

    public function content(): Content
    {
        $titre = e($this->objet->titre);
        $raison = e($this->raison);

        $html = "<p>Nous sommes désolés, votre annonce « {$titre} » a été retirée par l'administration.</p>"
            ."<p>Raison : {$raison}</p>";

        if ($this->nbAnnulees > 0) {
            $html .= "<p>{$this->nbAnnulees} réservation(s) à venir ont été annulées et les clients ont été prévenus.</p>";
        }

        $html .= '<p>Pour toute question, répondez à cet email.</p>';

        return new Content(htmlString: $html);
    }
}
