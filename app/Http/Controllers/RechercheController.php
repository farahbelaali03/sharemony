<?php

namespace App\Http\Controllers;

use App\Http\Requests\RechercheRequest;
use App\Models\Avis;
use App\Models\Categorie;
use App\Models\Critere;
use App\Models\Objet;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;

class RechercheController extends Controller
{
    private const PAR_PAGE = 12;

    /**
     * Page des résultats : la liste est chargée sans rechargement par recherche.js (EF-13 à EF-15).
     */
    public function index(RechercheRequest $request)
    {
        $categories = Categorie::query()->orderBy('nom')->get();

        return view('recherche.index', compact('categories'));
    }

    /**
     * Réponse JSON {objets, page, total, dernierePage} pour la mise à jour de la liste et de la carte.
     */
    public function filtrer(RechercheRequest $request): JsonResponse
    {
        $filtres = $request->validated();
        $resultats = $this->chercher($filtres);

        $jours = $this->nombreJours($filtres['debut'] ?? null, $filtres['fin'] ?? null);

        return response()->json([
            'objets' => $resultats->getCollection()
                ->map(fn (Objet $objet) => $this->versTableau($objet, $filtres, $jours))
                ->values(),
            'page' => $resultats->currentPage(),
            'total' => $resultats->total(),
            'dernierePage' => $resultats->lastPage(),
        ]);
    }

    /**
     * Fiche annonce (EF-16) : photos, prix, caution, disponibilité, propriétaire et avis publiés.
     */
    public function voir(Request $request, Objet $objet)
    {
        // RG-11 : une annonce archivée ou retirée n'est plus consultable
        // (une annonce en attente : seulement par l'administrateur, pour la vérifier).
        abort_unless($objet->statut === 'active' || ($objet->statut === 'en_attente' && $request->user()?->estAdmin()), 404);
        // annonce d'un compte désactivé : plus consultable
        abort_unless($objet->partenaire?->actif, 404);

        $objet = Objet::query()
            ->avecNotes()
            ->with(['photos', 'categorie', 'partenaire'])
            ->findOrFail($objet->id);

        // Période venue de la recherche : conservée pour pré-remplir la réservation.
        $validateur = Validator::make($request->query(), [
            'debut' => ['nullable', 'date_format:Y-m-d'],
            'fin' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:debut'],
        ]);
        $periode = $validateur->passes() ? array_filter($validateur->validated()) : [];

        $jours = $this->nombreJours($periode['debut'] ?? null, $periode['fin'] ?? null);

        // Avis publiés des clients sur cet objet (RG-09).
        $avis = Avis::query()
            ->where('publie', true)
            ->where('type', 'client_vers_partenaire')
            ->whereHas('reservation', fn ($requete) => $requete->where('id_objet', $objet->id))
            ->with('auteur')
            ->latest('date_avis')
            ->limit(10)
            ->get();

        // Moyenne de chaque critère de la famille, sur les avis publiés.
        $criteres = Critere::moyennesPourObjet($objet->id);

        return view('recherche.voir', compact('objet', 'periode', 'jours', 'avis', 'criteres'));
    }

    private function chercher(array $filtres): LengthAwarePaginator
    {
        return Objet::getDisponibles(
            $filtres['ville'] ?? null,
            $filtres['debut'] ?? null,
            $filtres['fin'] ?? null,
            Arr::only($filtres, ['categorie', 'prixMin', 'prixMax', 'notePartenaireMin', 'noteObjetMin', 'livraison', 'tri'])
        )->paginate(self::PAR_PAGE);
    }

    // Nombre de jours, dates incluses (RG-04) ; null si aucune période n'est demandée.
    private function nombreJours(?string $debut, ?string $fin): ?int
    {
        if (! $debut || ! $fin) {
            return null;
        }

        return (int) Carbon::parse($debut)->startOfDay()->diffInDays(Carbon::parse($fin)->startOfDay()) + 1;
    }

    // Données d'un objet pour la liste et la carte (coordonnées arrondies : RG-06).
    private function versTableau(Objet $objet, array $filtres, ?int $jours): array
    {
        $photo = $objet->photos->first();
        $periode = Arr::only($filtres, ['debut', 'fin']);
        $lien = url('/Annonces/'.$objet->id);
        if ($periode) {
            $lien .= '?'.http_build_query($periode);
        }

        return [
            'id' => $objet->id,
            'titre' => $objet->titre,
            'categorie' => $objet->categorie?->nom,
            'etat' => $objet->libelleEtat(),
            'ville' => $objet->ville,
            'prixJour' => (float) $objet->prix_jour,
            'total' => $jours ? (float) $objet->prix_jour * $jours : null,
            'jours' => $jours,
            'noteObjet' => $objet->note_objet !== null ? round((float) $objet->note_objet, 1) : null,
            'nbAvis' => (int) $objet->nb_avis_objet,
            'surnom' => $objet->partenaire?->surnom,
            'notePartenaire' => $objet->note_partenaire !== null ? round((float) $objet->note_partenaire, 1) : null,
            'livraison' => (bool) $objet->livraison_possible,
            'premium' => (bool) $objet->est_premium,
            'photo' => $photo ? url('/Photos/'.$photo->id) : null,
            'latitude' => $objet->latitude !== null ? round((float) $objet->latitude, 2) : null,
            'longitude' => $objet->longitude !== null ? round((float) $objet->longitude, 2) : null,
            'lien' => $lien,
        ];
    }
}