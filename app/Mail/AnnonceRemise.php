<?php

namespace App\Mail;

use App\Models\Objet;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

// email au propriétaire quand l'admin remet en ligne une annonce retirée
class AnnonceRemise extends Mailable
{
    public function __construct(public Objet $objet)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Sharemony : votre annonce est de nouveau en ligne');
    }

    public function content(): Content
    {
        $surnom = e($this->objet->partenaire->surnom);
        $titre = e($this->objet->titre);
        $lien = url('/Annonces/'.$this->objet->id);

        return new Content(htmlString: "<p>Bonjour {$surnom},</p>"
            ."<p>Votre annonce « {$titre} » est de nouveau en ligne.</p>"
            ."<p><a href=\"{$lien}\">Voir mon annonce</a></p>");
    }
}
