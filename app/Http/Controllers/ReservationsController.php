<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReserverRequest;
use App\Models\Objet;
use App\Models\Reservation;
use App\Services\Agent;
use App\Services\Caisse;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ReservationsController extends Controller
{
    public function afficherReservation(Request $request, Objet $objet)
    {
        abort_unless($objet->statut === 'active', 404);
        abort_if($request->user()->possede($objet), 403);
        return view('reservations.reserver', compact('objet'));
    }

    public function reserver(ReserverRequest $request, Objet $objet, Agent $agent)
    {
        abort_unless($objet->statut === 'active', 404);
        abort_if($request->user()->possede($objet), 403);
        $donnees = $request->validated();
        $debut = Carbon::parse($donnees['debut'])->startOfDay();
        $fin = Carbon::parse($donnees['fin'])->startOfDay();
        $livraison = (bool) ($donnees['livraison'] ?? false);

        if ($livraison && ! $objet->livraison_possible) {
            throw ValidationException::withMessages([
                'livraison' => 'La livraison n’est pas proposée pour cet objet.',
            ]);
        }

        if ($debut->lt($objet->date_debut_dispo) || $fin->gt($objet->date_fin_dispo)) {
            throw ValidationException::withMessages([
                'debut' => 'Objet indisponible sur ces dates.',
            ]);
        }

        $reservation = DB::transaction(function () use ($request, $objet, $debut, $fin, $livraison, $donnees) {
            Objet::whereKey($objet->id)->lockForUpdate()->firstOrFail();

            if (Reservation::chevauche($objet->id, $debut, $fin)) {
                throw ValidationException::withMessages([
                    'debut' => 'Objet indisponible sur ces dates.',
                ]);
            }

            $jours = (int) $debut->diffInDays($fin) + 1;

            return Reservation::create([
                'id_objet' => $objet->id,
                'id_client' => $request->user()->id,
                'date_debut' => $debut,
                'date_fin' => $fin,
                'prix_total' => Reservation::calculerPrix($objet, $jours, $livraison), // RG-05
                'livraison' => $livraison,
                'adresse_livraison' => $livraison ? $donnees['adresse_livraison'] : null,
            ]);
        });

        $agent->notifierDemande($reservation);

        return redirect()->route('reservations.mes')
            ->with('succes', 'Demande envoyée au partenaire.');
    }

    public function mesReservations(Request $request)
    {
        $reservations = Reservation::with(['objet.partenaire', 'avis', 'paiement'])
            ->where('id_client', $request->user()->id)
            ->orderByDesc('id') // la dernière réservation faite en premier
            ->paginate(10);

        return view('reservations.mes-reservations', compact('reservations'));
    }

    public function demandes(Request $request)
    {
        $demandes = Reservation::with(['objet', 'client', 'avis', 'paiement'])
            ->whereHas('objet', fn ($q) => $q->where('id_partenaire', $request->user()->id))
            ->orderByRaw("statut = 'en_attente' desc") // les demandes à traiter en premier
            ->orderByDesc('id') // puis la plus récente
            ->paginate(10);

        return view('reservations.demandes', compact('demandes'));
    }

    // POST /Reservations/accepter/{reservation} : EF-10, EF-24
    public function accepter(Reservation $reservation, Agent $agent)
    {
        Gate::authorize('repondre', $reservation);

        $reservation->statut = 'confirmee';
        $reservation->save();

        $agent->notifierDecision($reservation);

        return back()->with('succes', 'Demande acceptée.');
    }

    // POST /Reservations/refuser/{reservation} : EF-10, EF-24
    public function refuser(Reservation $reservation, Agent $agent)
    {
        Gate::authorize('repondre', $reservation);

        $reservation->statut = 'refusee';
        $reservation->save();

        $agent->notifierDecision($reservation);

        return back()->with('succes', 'Demande refusée.');
    }

    // POST /Reservations/annuler/{reservation} : RG-07
    public function annuler(Reservation $reservation, Agent $agent, Caisse $caisse)
    {
        Gate::authorize('annuler', $reservation);

        $reservation->statut = 'annulee';
        $reservation->save();

        $agent->notifierAnnulation($reservation);

        // une location déjà payée est remboursée
        $remboursement = match ($caisse->rembourserReservation($reservation)) {
            true => ' Votre paiement est remboursé.',
            false => ' Votre remboursement sera traité par l\'administration.',
            null => '',
        };

        return redirect()->route('reservations.mes')
            ->with('succes', 'Réservation annulée. Les dates sont de nouveau libres.'.$remboursement);
    }
}
