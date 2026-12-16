<?php

namespace App\Mail;

use App\Models\Objet;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

// email au propriétaire quand l'admin valide ou refuse sa nouvelle annonce
class DecisionAnnonce extends Mailable
{
    public function __construct(public Objet $objet, public ?string $raison = null)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->objet->statut === 'active'
            ? 'Sharemony : votre annonce est en ligne'
            : 'Sharemony : votre annonce n\'est pas validée');
    }

    public function content(): Content
    {
        $surnom = e($this->objet->partenaire->surnom);
        $titre = e($this->objet->titre);

        if ($this->objet->statut === 'active') {
            return new Content(htmlString: "<p>Bonjour {$surnom},</p>"
                ."<p>Votre annonce « {$titre} » a été validée : elle est maintenant visible dans la recherche.</p>");
        }

        $raison = e($this->raison);

        return new Content(htmlString: "<p>Bonjour {$surnom},</p>"
            ."<p>Votre annonce « {$titre} » n'a pas été validée par l'administration.</p>"
            ."<p>Raison : {$raison}</p>"
            .'<p>Vous pouvez la corriger depuis « Mes annonces » : elle sera de nouveau vérifiée.</p>');
    }
}
