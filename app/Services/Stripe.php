<?php

namespace App\Services;

use App\Models\Paiement;
use RuntimeException;
use Stripe\Checkout\Session;
use Stripe\Event;
use Stripe\StripeClient;
use Stripe\Webhook;

// Les appels à Stripe. Le membre saisit sa carte sur la page de Stripe, jamais sur notre site.
class Stripe
{
    private function client(): StripeClient
    {
        $cle = (string) config('services.stripe.secret');

        // seulement une clé de test : aucun argent réel ne doit circuler
        if (! str_contains($cle, '_test_')) {
            throw new RuntimeException('Clé de test Stripe absente (STRIPE_SECRET dans le fichier .env).');
        }

        return new StripeClient($cle);
    }

    // crée la page de paiement ; Stripe renvoie ensuite le membre vers notre site
    public function creerSession(Paiement $paiement): Session
    {
        return $this->client()->checkout->sessions->create([
            'mode' => 'payment',
            'locale' => 'fr',
            'allowed_payment_method_types' => ['card'],
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => 'mad',
                    'unit_amount' => (int) round($paiement->montant * 100), // en centimes
                    'product_data' => ['name' => $paiement->libelle()],
                ],
            ]],
            'client_reference_id' => (string) $paiement->id,
            'expires_at' => now()->addHour()->timestamp,
            'success_url' => url('/Paiements/retour').'?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => url('/Paiements/annule/'.$paiement->id),
        ]);
    }

    public function lireSession(string $id): Session
    {
        return $this->client()->checkout->sessions->retrieve($id);
    }

    // la clé d'idempotence évite de rembourser deux fois le même paiement
    public function rembourser(Paiement $paiement): void
    {
        $this->client()->refunds->create(
            ['payment_intent' => $paiement->reference_stripe],
            ['idempotency_key' => 'remboursement-'.$paiement->session_stripe]
        );
    }

    // vérifie que le message vient bien de Stripe (signature)
    public function lireEvenement(string $contenu, string $signature): Event
    {
        $secret = (string) config('services.stripe.webhook_secret');

        if ($secret === '') {
            throw new RuntimeException('Secret du webhook Stripe absent (STRIPE_WEBHOOK_SECRET dans le fichier .env).');
        }

        return Webhook::constructEvent($contenu, $signature, $secret);
    }
}
