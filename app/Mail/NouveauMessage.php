<?php

namespace App\Mail;

use App\Models\Message;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

// Tableau 13 du cahier des charges : aperçu du message et lien vers la messagerie.
class NouveauMessage extends Mailable
{
    use SerializesModels;

    public function __construct(public Message $message) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Sharemony : nouveau message de '.$this->message->expediteur->surnom);
    }

    public function content(): Content
    {
        $auteur = e($this->message->expediteur->surnom);
        $objet = e($this->message->objet->titre);
        $apercu = e(Str::limit($this->message->contenu, 120));
        $lien = url('/Messages/'.$this->message->id_objet.'/'.$this->message->id_expediteur);

        return new Content(
            htmlString: "<p>{$auteur} vous a écrit au sujet de « {$objet} » :</p>"
                ."<blockquote>{$apercu}</blockquote>"
                ."<p><a href=\"{$lien}\">Répondre sur Sharemony</a></p>"
        );
    }
}
