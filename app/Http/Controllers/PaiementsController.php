<?php

namespace App\Http\Controllers;

use App\Models\Paiement;
use App\Models\Reservation;
use App\Services\Caisse;
use App\Services\Stripe;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PaiementsController extends Controller
{
    // le client paie une location acceptée par le propriétaire
    public function payerReservation(Reservation $reservation, Caisse $caisse)
    {
        Gate::authorize('payer', $reservation);

        $adresse = $caisse->ouvrir([
            'id_utilisateur' => auth()->id(),
            'id_objet' => $reservation->id_objet,
            'id_reservation' => $reservation->id,
            'type' => 'reservation',
            'montant' => $reservation->prix_total, // prix calculé par le serveur (RG-05)
        ]);

        return $adresse
            ? redirect()->away($adresse)
            : back()->with('erreur', 'Le paiement en ligne est indisponible pour le moment. Réessayez plus tard.');
    }

    // Stripe renvoie le membre ici après le paiement : on vérifie auprès de Stripe avant de valider
    public function retour(Request $request, Stripe $stripe, Caisse $caisse)
    {
        $paiement = Paiement::where('session_stripe', (string) $request->query('session_id'))
            ->where('id_utilisateur', auth()->id())
            ->firstOrFail();

        try {
            $confirme = $caisse->confirmer($stripe->lireSession($paiement->session_stripe));
        } catch (\Throwable $e) {
            report($e);
            $confirme = null;
        }

        $page = redirect($this->page($paiement));

        return match ($confirme?->statut) {
            'paye' => $page->with('succes', $paiement->type === 'premium'
                ? 'Paiement réussi : « '.$paiement->objet->titre.' » est en première page.'
                : 'Paiement réussi : votre location de « '.$paiement->objet->titre.' » est payée.'),
            'rembourse', 'a_rembourser' => $page->with('erreur', 'Ce paiement n\'était plus nécessaire : il vous est remboursé.'),
            default => $page->with('erreur', 'Le paiement n\'est pas encore confirmé. Vérifiez cette page dans quelques minutes avant de payer à nouveau.'),
        };
    }

    // le membre a cliqué sur « Retour » sur la page de Stripe : rien n'est payé
    public function annule(Paiement $paiement)
    {
        abort_if($paiement->id_utilisateur != auth()->id(), 403);

        return redirect($this->page($paiement))->with('erreur', 'Paiement abandonné : rien n\'a été débité.');
    }

    // message envoyé par Stripe, même si le membre ferme la page juste après avoir payé
    public function webhook(Request $request, Stripe $stripe, Caisse $caisse)
    {
        try {
            $evenement = $stripe->lireEvenement($request->getContent(), (string) $request->header('Stripe-Signature'));
        } catch (\Throwable $e) {
            report($e);
            abort(400);
        }

        if ($evenement->type === 'checkout.session.completed') {
            $caisse->confirmer($evenement->data->object);
        }

        return response()->noContent();
    }

    private function page(Paiement $paiement): string
    {
        return $paiement->type === 'premium' ? '/Objets/mesAnnonces' : '/Reservations/mesReservations';
    }
}
