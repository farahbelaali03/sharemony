<?php

namespace App\Mail;

use App\Models\Objet;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

// Alerte envoyée aux abonnés quand une annonce de leur famille ou de leur ville est publiée ou modifiée (EF-23)
class AlerteAnnonce extends Mailable
{
    public function __construct(public Objet $objet, public bool $nouvelle)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->nouvelle ? 'Sharemony : nouvelle annonce pour votre alerte' : 'Sharemony : annonce modifiée pour votre alerte');
    }

    public function content(): Content
    {
        $titre = e($this->objet->titre);
        $famille = e($this->objet->categorie?->nom ?? '');
        $ville = e($this->objet->ville);
        $prix = rtrim(rtrim(number_format((float) $this->objet->prix_jour, 2, ',', ' '), '0'), ',');
        $lien = url('/Annonces/'.$this->objet->id);
        $alertes = url('/Abonnements');

        $html = '<p>'.($this->nouvelle ? 'Une nouvelle annonce correspond à votre alerte :' : 'Une annonce qui correspond à votre alerte a été modifiée :').'</p>'
            ."<p><strong>« {$titre} »</strong><br>{$famille} · {$ville} · {$prix} DH par jour</p>"
            .'<p><a href="'.$lien.'">Voir l\'annonce</a></p>'
            .'<p>Pour gérer vos alertes ou vous désabonner : <a href="'.$alertes.'">Mes alertes</a>.</p>';

        return new Content(htmlString: $html);
    }
}
