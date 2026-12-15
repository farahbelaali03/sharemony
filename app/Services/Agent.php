<?php

namespace App\Services;

use App\Mail\AlerteAnnonce;
use App\Mail\CodeConnexion;
use App\Mail\DecisionReservation;
use App\Mail\LienMotDePasse;
use App\Mail\NouveauMessage;
use App\Mail\NouvelleDemande;
use App\Mail\RelanceAvis;
use App\Mail\ReservationAnnulee;
use App\Models\Abonnement;
use App\Models\Message;
use App\Models\Notification;
use App\Models\Objet;
use App\Models\Reservation;
use App\Models\Utilisateur;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

// Acteur « Système » : tous les messages automatiques passent par ici (jamais de Mail:: dans un contrôleur).
class Agent
{
    // B1 (audit) : un email qui échoue ne doit jamais provoquer une erreur 500.
    // Retourne true si l'email est parti, false sinon (l'erreur est écrite dans le journal).
    private function envoyer(string $destinataire, Mailable $email): bool
    {
        try {
            Mail::to($destinataire)->send($email);

            return true;
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }

    /**
     * Notification dans l'application et, si un email est donné, envoi de l'email (EF-21).
     * Message au format « Titre : détail », par exemple « Nouvelle demande : Guitare, du 10/12 au 12/12 ».
     * La notification est enregistrée même si l'email échoue.
     */
    public function notifier(Utilisateur $destinataire, string $message, ?string $lien = null, ?Mailable $email = null): void
    {
        Notification::create([
            'id_utilisateur' => $destinataire->id,
            'message' => mb_substr($message, 0, 255),
            'lien' => $lien,
        ]);

        if ($email !== null) {
            $this->envoyer($destinataire->email, $email);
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

    // Code de connexion à six chiffres envoyé par email (EF-03, RG-14). Retourne false si l'envoi a échoué.
    public function envoyerCode(Utilisateur $utilisateur, string $code): bool
    {
        return $this->envoyer($utilisateur->email, new CodeConnexion($utilisateur, $code));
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

    /**
     * Alertes (EF-23, RG-15) : prévient les membres abonnés à la famille et/ou à la ville
     * d'une annonce publiée ou modifiée. Une seule notification par membre, même s'il a
     * plusieurs alertes qui correspondent ; jamais le propriétaire lui-même, jamais un compte désactivé.
     */
    public function notifierAbonnes(Objet $objet, bool $nouvelle): int
    {
        // relu en base : une annonce qui vient d'être créée n'a pas encore son statut par défaut en mémoire
        $objet->refresh()->load('partenaire', 'categorie');

        // une annonce archivée, retirée ou d'un compte désactivé n'est pas visible : personne n'est prévenu
        if ($objet->statut !== 'active' || ! $objet->partenaire->actif) {
            return 0;
        }

        $abonnes = Abonnement::with('utilisateur')
            ->where('id_utilisateur', '!=', $objet->id_partenaire)
            ->where(fn ($requete) => $requete->whereNull('id_categorie')->orWhere('id_categorie', $objet->id_categorie))
            ->whereHas('utilisateur', fn ($requete) => $requete->where('actif', true))
            ->get()
            ->filter(fn (Abonnement $abonnement) => $abonnement->concerne($objet))
            ->unique('id_utilisateur')
            ->pluck('utilisateur');

        $message = ($nouvelle ? 'Nouvelle annonce : ' : 'Annonce modifiée : ')
            .'« '.$objet->titre.' » à '.$objet->ville.', '.rtrim(rtrim(number_format((float) $objet->prix_jour, 2, ',', ''), '0'), ',').' DH/jour';

        foreach ($abonnes as $abonne) {
            $this->notifier($abonne, $message, '/Annonces/'.$objet->id, new AlerteAnnonce($objet, $nouvelle));
        }

        return $abonnes->count();
    }

    // Lien de réinitialisation du mot de passe (EF-04). Retourne false si l'envoi a échoué.
    public function envoyerLienMotDePasse(Utilisateur $utilisateur, string $token): bool
    {
        return $this->envoyer($utilisateur->email, new LienMotDePasse($utilisateur, $token));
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