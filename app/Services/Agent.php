<?php

namespace App\Services;

use App\Mail\NouvelleDemande;
use App\Mail\CodeConnexion;
use App\Mail\DecisionReservation;
use App\Mail\ReservationAnnulee;
use App\Models\Utilisateur;
use App\Models\Notification;
use App\Models\Reservation;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;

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
        // B4 (Amal) : décision du propriétaire, prévenue au client (EF-24)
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

    // B4 (Amal) : annulation par le client, prévenue au propriétaire (RG-07)
    public function notifierAnnulation(Reservation $reservation): void
    {
        $this->notifier(
            $reservation->objet->partenaire,
            "Le client a annulé sa réservation de « {$reservation->objet->titre} ».",
            '/Reservations/demandes',
            new ReservationAnnulee($reservation)
        );
    }
}
