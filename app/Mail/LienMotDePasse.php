<?php

namespace App\Mail;

use App\Models\Utilisateur;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class LienMotDePasse extends Mailable
{
    // Le jeton est public pour les tests ; il n'est jamais stocké en clair (haché par le broker)
    public function __construct(public Utilisateur $utilisateur, public string $token)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Sharemony : réinitialisation de votre mot de passe');
    }

    public function content(): Content
    {
        $lien = url('/Utilisateurs/reinitialiser/'.$this->token).'?email='.urlencode($this->utilisateur->email);

        return new Content(view: 'emails.lien-mot-de-passe', with: ['lien' => $lien, 'surnom' => $this->utilisateur->surnom]);
    }
}
