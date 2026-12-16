<?php

namespace App\Mail;

use App\Models\Utilisateur;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

// email envoyé quand l'admin désactive ou réactive un compte
class EtatCompte extends Mailable
{
    public function __construct(public Utilisateur $utilisateur, public ?string $raison = null)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->utilisateur->actif
            ? 'Sharemony : votre compte est réactivé'
            : 'Sharemony : votre compte est désactivé');
    }

    public function content(): Content
    {
        $surnom = e($this->utilisateur->surnom);

        if ($this->utilisateur->actif) {
            return new Content(htmlString: "<p>Bonjour {$surnom},</p>"
                .'<p>Votre compte Sharemony a été réactivé. Vous pouvez de nouveau vous connecter.</p>');
        }

        $raison = e($this->raison);

        return new Content(htmlString: "<p>Bonjour {$surnom},</p>"
            .'<p>Nous sommes désolés, votre compte Sharemony a été désactivé par l\'administration.</p>'
            ."<p>Raison : {$raison}</p>"
            .'<p>Vous ne pouvez plus vous connecter et vos annonces ne sont plus visibles. '
            .'Pour toute question, répondez à cet email.</p>');
    }
}
