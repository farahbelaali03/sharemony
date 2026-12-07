<?php

namespace App\Mail;

use App\Models\Utilisateur;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class CodeConnexion extends Mailable
{
    // Le code est public pour que les tests puissent le lire ; il n'est jamais stocké en clair.
    public function __construct(public Utilisateur $utilisateur, public string $code)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Sharemony : votre code de connexion');
    }

    public function content(): Content
    {
        $surnom = e($this->utilisateur->surnom);

        return new Content(
            htmlString: "<p>Bonjour {$surnom},</p>"
                ."<p>Votre code de connexion est : <strong>{$this->code}</strong></p>"
                .'<p>Il est valable 10 minutes et ne peut être utilisé qu’une fois. '
                .'Si vous n’êtes pas à l’origine de cette connexion, ignorez cet email.</p>'
        );
    }
}
