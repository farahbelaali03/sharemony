<?php

namespace App\Services;

use App\Models\Objet;
use App\Models\Paiement;
use App\Models\Premium;
use App\Models\Reservation;
use Illuminate\Support\Facades\DB;
use Stripe\Checkout\Session;

// Règles des paiements : ce qui se passe quand un paiement est créé, confirmé ou remboursé
class Caisse
{
    public function __construct(private Stripe $stripe, private Agent $agent)
    {
    }

    // enregistre le paiement et retourne l'adresse de la page Stripe (null si Stripe ne répond pas)
    public function ouvrir(array $donnees): ?string
    {
        $paiement = Paiement::create($donnees);

        try {
            $session = $this->stripe->creerSession($paiement);
        } catch (\Throwable $e) {
            report($e);
            $paiement->delete();

            return null;
        }

        $paiement->session_stripe = $session->id;
        $paiement->save();

        return $session->url;
    }

    /**
     * Appelée par le retour du membre ET par le webhook : le paiement n'est traité qu'une fois.
     * Retourne le paiement, ou null si la session est inconnue ou pas payée.
     */
    public function confirmer(Session $session): ?Paiement
    {
        if ($session->payment_status !== 'paid') {
            return null;
        }

        $premium = null;
        $nouveau = false;

        $paiement = DB::transaction(function () use ($session, &$premium, &$nouveau) {
            $paiement = Paiement::where('session_stripe', $session->id)->first();

            if (! $paiement) {
                return null;
            }

            // l'annonce est verrouillée : deux confirmations en même temps passent l'une après l'autre
            Objet::whereKey($paiement->id_objet)->lockForUpdate()->first();
            $paiement = Paiement::whereKey($paiement->id)->lockForUpdate()->first();

            if ($paiement->statut !== 'en_attente') {
                return $paiement; // déjà traité
            }

            $nouveau = true;
            $utile = $this->encoreUtile($paiement);

            $paiement->reference_stripe = $session->payment_intent;
            $paiement->date_paiement = now();
            $paiement->statut = $utile ? 'paye' : 'a_rembourser';
            $paiement->save();

            if ($utile && $paiement->type === 'premium') {
                $premium = Premium::activer($paiement->objet, $paiement->duree_jours);
            }

            return $paiement;
        });

        if ($nouveau && $paiement->statut === 'paye') {
            $this->agent->notifierPaiement($paiement, $premium);
        } elseif ($nouveau) {
            $this->rembourser($paiement);
        }

        return $paiement;
    }

    // annonce retirée, réservation annulée ou déjà payée entre-temps : l'argent est rendu
    private function encoreUtile(Paiement $paiement): bool
    {
        if ($paiement->type === 'premium') {
            return $paiement->objet->statut === 'active';
        }

        return $paiement->reservation->statut === 'confirmee'
            && ! $paiement->reservation->paiement()->exists();
    }

    // rend l'argent ; si Stripe ne répond pas, l'admin peut réessayer (statut a_rembourser)
    public function rembourser(Paiement $paiement): bool
    {
        try {
            $this->stripe->rembourser($paiement);
        } catch (\Throwable $e) {
            report($e);
            $paiement->statut = 'a_rembourser';
            $paiement->save();

            return false;
        }

        $paiement->statut = 'rembourse';
        $paiement->save();
        $this->agent->notifierRemboursement($paiement);

        return true;
    }

    // réservation annulée : si elle était payée, le client est remboursé
    public function rembourserReservation(Reservation $reservation): ?bool
    {
        $paiement = $reservation->paiement()->first();

        return $paiement ? $this->rembourser($paiement) : null;
    }
}
