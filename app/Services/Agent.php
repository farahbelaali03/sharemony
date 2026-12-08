<?php

namespace App\Services;

use App\Mail\NouvelleDemande;
use App\Mail\CodeConnexion;
use App\Mail\DecisionReservation;
use App\Mail\ReservationAnnulee;
use App\Mail\LienMotDePasse;
use App\Mail\RelanceAvis;
use App\Models\Utilisateur;
use App\Models\Notification;
use App\Models\Reservation;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;
use App\Mail\NouveauMessage;
use App\Models\Message;
use Illuminate\Support\Str;

// Acteur « Système » : tous les messages automatiques passent par ici (jamais de Mail:: dans un contrôleur).
class Agent
{
    /**
     * Notification dans l'application et, si un email est donné, envoi de l'email (EF-21).
     * Message au format « Titre : détail », par exemple « Nouvelle demande : Guitare, du 10/12 au 12/12 ».
     */
    public function notifier(Utilisateur $destinataire, string $message, ?string $lien = null, ?Mailable $email = null): void
    {
        Notification::create([
            'id_utilisateur' => $destinataire->id,
            'message' => mb_substr($message, 0, 255),
            'lien' => $lien,
        ]);

        if ($email !== null) {
            Mail::to($destinataire->email)->send($email);
        }
    }

    public function notifierDemande(Reservation $reservation): void
    {
        $partenaire = $reservation->objet->partenaire;

        $this->notifier(
            $partenaire,
            'Nouvelle demande : '.$reservation->objet->titre.', du '.$reservation->date_debut->format('d/m')
                .' au '.$reservation->date_fin->format('d/m'),
            '/Reservations/demandes',
            new NouvelleDemande($reservation),
        );
    }
        // B2 (Amal) : code de connexion à six chiffres envoyé par email (EF-03, RG-14)
        public function envoyerCode(Utilisateur $utilisateur, string $code): void
    {
        Mail::to($utilisateur->email)->send(new CodeConnexion($utilisateur, $code));
    }

    // Décision du propriétaire, prévenue au client (EF-24)
    public function notifierDecision(Reservation $reservation): void
    {
        $acceptee = $reservation->statut === 'confirmee';
        $titre = $reservation->objet->titre;

        $this->notifier(
            $reservation->client,
            $acceptee
                ? "Votre demande pour « {$titre} » est acceptée."
                : "Votre demande pour « {$titre} » est refusée.",
            '/Reservations/mesReservations',
            new DecisionReservation($reservation, $acceptee)
        );
    }

    // Annulation par le client, prévenue au propriétaire (RG-07)
    public function notifierAnnulation(Reservation $reservation): void
    {
        $this->notifier(
            $reservation->objet->partenaire,
            "Le client a annulé sa réservation de « {$reservation->objet->titre} ».",
            '/Reservations/demandes',
            new ReservationAnnulee($reservation)
        );
    }

    // Nouveau message (EF-20) : aperçu dans la notification et email au destinataire.
    public function notifierMessage(Message $message): void
    {
        $this->notifier(
            $message->destinataire,
            'Nouveau message : '.$message->expediteur->surnom.' : « '.Str::limit($message->contenu, 80).' »',
            '/Messages/'.$message->id_objet.'/'.$message->id_expediteur,
            new NouveauMessage($message),
        );
    }
            // B-MDP (Amal) : lien de réinitialisation du mot de passe (EF-04)
    public function envoyerLienMotDePasse(Utilisateur $utilisateur, string $token): void
    {
        Mail::to($utilisateur->email)->send(new LienMotDePasse($utilisateur, $token));
    }

    // Rappel J+3 et J+6 à la personne qui n'a pas encore donné son avis (EF-25)
    public function relancerAvis(Reservation $reservation, Utilisateur $personne): void
    {
        $this->notifier(
            $personne,
            'Donnez votre avis : « '.$reservation->objet->titre.' », location terminée le '.$reservation->date_fin->format('d/m').'.',
            '/Avis/evaluer/'.$reservation->id,
            new RelanceAvis($reservation),
        );
    }
}