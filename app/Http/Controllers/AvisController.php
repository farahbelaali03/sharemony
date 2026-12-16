<?php

namespace App\Http\Controllers;

use App\Http\Requests\AvisRequest;
use App\Models\Avis;
use App\Models\Reservation;
use App\Services\Agent;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

// Évaluations croisées (EF-22, RG-08 à RG-10, maquettes 18 et 19).
class AvisController extends Controller
{
    public function afficher(Request $request, Reservation $reservation)
    {
        Gate::authorize('evaluer', [Avis::class, $reservation]);

        $reservation->load(['objet.photos', 'objet.partenaire', 'objet.categorie.criteres', 'client']);
        $estClient = (int) $reservation->id_client === (int) $request->user()->id;
        $autre = $estClient ? $reservation->objet->partenaire : $reservation->client;
        // seul le client note les critères de la famille de l'instrument
        $criteres = $estClient ? $reservation->objet->categorie->criteres : collect();

        return view('avis.evaluer', compact('reservation', 'estClient', 'autre', 'criteres'));
    }

    public function enregistrer(AvisRequest $request, Reservation $reservation, Agent $agent)
    {
        Gate::authorize('evaluer', [Avis::class, $reservation]);

        $moi = $request->user();
        $estClient = (int) $reservation->id_client === (int) $moi->id;
        $donnees = $request->validated();

        try {
            $publies = DB::transaction(function () use ($reservation, $moi, $estClient, $donnees) {
                $nouvelAvis = Avis::create([
                    'id_reservation' => $reservation->id,
                    'id_auteur' => $moi->id,
                    'type' => $estClient ? 'client_vers_partenaire' : 'partenaire_vers_client',
                    'note_etat' => $estClient ? $donnees['note_etat'] : null,
                    'note_sympathie' => $donnees['note_sympathie'],
                    'commentaire' => $donnees['commentaire'] ?? null,
                    'publie' => false,
                ]);

                foreach ($donnees['criteres'] ?? [] as $idCritere => $note) {
                    $nouvelAvis->notesCriteres()->create(['id_critere' => $idCritere, 'note' => $note]);
                }

                // RG-09 : les deux avis deviennent visibles quand le client et le partenaire ont répondu.
                $avis = Avis::where('id_reservation', $reservation->id)->lockForUpdate()->get();
                if ($avis->count() === 2) {
                    Avis::where('id_reservation', $reservation->id)->update(['publie' => true]);

                    return true;
                }

                return false;
            });
        } catch (QueryException) {
            // Double envoi du formulaire : la contrainte unique (id_reservation, id_auteur) a refusé le second avis.
            abort(403);
        }

        $reservation->load(['objet.partenaire', 'client']);
        $autre = $estClient ? $reservation->objet->partenaire : $reservation->client;
        $titre = $reservation->objet->titre;

        if ($publies) {
            $agent->notifier($autre, 'Avis publiés : votre location de « '.$titre.' »', '/Annonces/'.$reservation->id_objet);
            $agent->notifier($moi, 'Avis publiés : votre location de « '.$titre.' »', '/Annonces/'.$reservation->id_objet);
        } else {
            $agent->notifier(
                $autre,
                'Votre avis est attendu : '.$moi->surnom.' a donné son avis sur « '.$titre.' », avant le '
                    .Avis::dateLimite($reservation)->format('d/m'),
                '/Avis/evaluer/'.$reservation->id,
            );
        }

        return redirect()
            ->route($estClient ? 'reservations.mes' : 'reservations.demandes')
            ->with('succes', $publies
                ? 'Merci ! Les deux avis sont maintenant publiés.'
                : 'Merci ! Votre avis sera publié quand l’autre personne aura répondu, ou au plus tard une semaine après la fin de la location.');
    }
}
