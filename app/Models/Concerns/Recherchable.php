<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * Recherche d'objets disponibles et notes calculées (EF-13, EF-14, RG-03, RG-10, RG-11).
 * Ce trait est utilisé par le modèle Objet : seule la ligne « use Recherchable; » y est ajoutée.
 */
trait Recherchable
{
    // Note de l'objet : moyenne de note_etat des avis publiés client -> partenaire (RG-09, RG-10).
    private static function sqlNoteObjet(): string
    {
        return '(select avg(a.note_etat) from avis a join reservation r on r.id = a.id_reservation '
            ."where r.id_objet = objet.id and a.type = 'client_vers_partenaire' and a.publie = 1)";
    }

    private static function sqlNbAvisObjet(): string
    {
        return '(select count(*) from avis a join reservation r on r.id = a.id_reservation '
            ."where r.id_objet = objet.id and a.type = 'client_vers_partenaire' and a.publie = 1)";
    }

    // Note du partenaire : moyenne de note_sympathie des avis publiés reçus sur l'ensemble de ses objets.
    private static function sqlNotePartenaire(): string
    {
        return '(select avg(a.note_sympathie) from avis a join reservation r on r.id = a.id_reservation '
            .'join objet o2 on o2.id = r.id_objet '
            ."where o2.id_partenaire = objet.id_partenaire and a.type = 'client_vers_partenaire' and a.publie = 1)";
    }

    // Annonce premium : option active entre sa date de début et sa date de fin.
    private static function sqlPremium(): string
    {
        return '(select count(*) from premium p where p.id_objet = objet.id and p.actif = 1 '
                        .'and current_date between p.date_debut and p.date_fin)';
    }

    /**
     * Ajoute les colonnes calculées note_objet, nb_avis_objet, note_partenaire et est_premium.
     */
    public function scopeAvecNotes(Builder $requete): Builder
    {
        return $requete
            ->select('objet.*')
            ->selectRaw(self::sqlNoteObjet().' as note_objet')
            ->selectRaw(self::sqlNbAvisObjet().' as nb_avis_objet')
            ->selectRaw(self::sqlNotePartenaire().' as note_partenaire')
            ->selectRaw('('.self::sqlPremium().' > 0) as est_premium');
    }

    /**
     * Annonces montrées au public : actives, période de disponibilité pas encore finie,
     * propriétaire dont le compte est actif (RG-11).
     */
    public function scopeVisibles(Builder $requete): Builder
    {
        return $requete->where('objet.statut', 'active')
            ->whereDate('objet.date_fin_dispo', '>=', today())
            ->whereHas('partenaire', fn ($q) => $q->where('actif', true));
    }

    /**
     * Objets actifs disponibles sur TOUTE la période demandée (RG-03, RG-11).
     * Les annonces premium passent en tête ; le tri par défaut est le prix croissant.
     *
     * @param  array<string, mixed>  $filtres  categorie, prixMin, prixMax, notePartenaireMin, noteObjetMin, livraison, tri
     */
    public static function getDisponibles(?string $ville, ?string $debut, ?string $fin, array $filtres = []): Builder
    {
        $requete = static::query()
            ->avecNotes()
            ->with(['photos', 'categorie', 'partenaire'])
            ->visibles();

        if ($ville !== null && $ville !== '') {
            $requete->where('objet.ville', $ville);
        }

        if ($debut && $fin) {
            // La période de disponibilité de l'objet contient toute la période demandée…
            $requete->where('objet.date_debut_dispo', '<=', $debut)
                ->where('objet.date_fin_dispo', '>=', $fin)
                // …et aucune réservation en attente ou confirmée ne la chevauche (RG-03).
                ->whereNotExists(function ($sous) use ($debut, $fin) {
                    $sous->selectRaw('1')
                        ->from('reservation')
                        ->whereColumn('reservation.id_objet', 'objet.id')
                        ->whereIn('reservation.statut', ['en_attente', 'confirmee'])
                        ->where('reservation.date_debut', '<=', $fin)
                        ->where('reservation.date_fin', '>=', $debut);
                });
        }

        if (! empty($filtres['categorie'])) {
            $requete->where('objet.id_categorie', $filtres['categorie']);
        }
        if (isset($filtres['prixMin']) && $filtres['prixMin'] !== '') {
            $requete->where('objet.prix_jour', '>=', $filtres['prixMin']);
        }
        if (isset($filtres['prixMax']) && $filtres['prixMax'] !== '') {
            $requete->where('objet.prix_jour', '<=', $filtres['prixMax']);
        }
        if (! empty($filtres['livraison'])) {
            $requete->where('objet.livraison_possible', true);
        }
        // Deux filtres de note séparés (EF-13) ; un objet sans avis n'a pas de note.
        if (! empty($filtres['notePartenaireMin'])) {
            $requete->whereRaw(self::sqlNotePartenaire().' >= ?', [$filtres['notePartenaireMin']]);
        }
        if (! empty($filtres['noteObjetMin'])) {
            $requete->whereRaw(self::sqlNoteObjet().' >= ?', [$filtres['noteObjetMin']]);
        }

        $requete->orderByRaw(self::sqlPremium().' > 0 desc');

        return match ($filtres['tri'] ?? 'prix_asc') {
            'prix_desc' => $requete->orderByDesc('objet.prix_jour'),
            'note' => $requete->orderByRaw(self::sqlNoteObjet().' desc'),
            default => $requete->orderBy('objet.prix_jour'),
        };
    }

    // Libellé de l'état pour l'affichage.
    public function libelleEtat(): string
    {
        return match ($this->etat) {
            'neuf' => 'Neuf',
            'tres_bon' => 'Très bon état',
            'bon' => 'Bon état',
            'use' => 'Usé',
            default => '',
        };
    }
}
