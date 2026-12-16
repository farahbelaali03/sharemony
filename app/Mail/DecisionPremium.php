<?php

namespace App\Mail;

use App\Models\DemandePremium;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

// email au propriétaire quand l'admin accepte ou refuse sa demande premium
class DecisionPremium extends Mailable
{
    // $fin : date de fin du premium (demande acceptée), $raison : motif du refus
    public function __construct(public DemandePremium $demande, public ?string $fin = null, public ?string $raison = null)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->demande->statut === 'acceptee'
            ? 'Sharemony : votre option premium est activée'
            : 'Sharemony : votre demande premium est refusée');
    }

    public function content(): Content
    {
        $objet = $this->demande->objet;
        $surnom = e($objet->partenaire->surnom);
        $titre = e($objet->titre);

        if ($this->demande->statut === 'acceptee') {
            return new Content(htmlString: "<p>Bonjour {$surnom},</p>"
                ."<p>Votre demande premium de {$this->demande->duree_jours} jours est acceptée : "
                ."« {$titre} » est en première page jusqu'au {$this->fin}.</p>");
        }

        $raison = e($this->raison);

        return new Content(htmlString: "<p>Bonjour {$surnom},</p>"
            ."<p>Votre demande premium pour « {$titre} » n'a pas été acceptée.</p>"
            ."<p>Raison : {$raison}</p>"
            .'<p>Pour toute question, répondez à cet email.</p>');
    }
}
