<?php

namespace App\Mail;

use App\Models\Utilisateur;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

// email après un paiement ou un remboursement
class InfoPaiement extends Mailable
{
    public function __construct(public Utilisateur $destinataire, public string $sujet, public string $texte)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Sharemony : '.$this->sujet);
    }

    public function content(): Content
    {
        return new Content(htmlString: '<p>Bonjour '.e($this->destinataire->surnom).',</p><p>'.e($this->texte).'</p>');
    }
}
