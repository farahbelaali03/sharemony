<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

// Abonnement aux alertes (EF-19) : famille et/ou ville suivies par un membre.
class Abonnement extends Model
{
    protected $table = 'abonnement';

    public $timestamps = false;

    protected $fillable = ['id_utilisateur', 'id_categorie', 'ville'];

    protected function casts(): array
    {
        return [
            'date_creation' => 'datetime',
        ];
    }

    public function utilisateur()
    {
        return $this->belongsTo(Utilisateur::class, 'id_utilisateur');
    }

    public function categorie()
    {
        return $this->belongsTo(Categorie::class, 'id_categorie');
    }

    // Abonnements d'un membre
    public function scopeDe($requete, Utilisateur $utilisateur)
    {
        return $requete->where('id_utilisateur', $utilisateur->id);
    }

    // « Cordes · Tétouan », « Cordes · toutes les villes », « Toutes les familles · Martil »
    public function libelle(): string
    {
        return ($this->categorie?->nom ?? 'Toutes les familles').' · '.($this->ville ?? 'toutes les villes');
    }

    // Vrai si l'annonce correspond à l'abonnement (EF-23, RG-15) : même famille et même ville,
    // un champ vide voulant dire « toutes ». La ville est comparée sans tenir compte des majuscules.
    public function concerne(Objet $objet): bool
    {
        $memeFamille = $this->id_categorie === null || (int) $this->id_categorie === (int) $objet->id_categorie;
        $memeVille = $this->ville === null || self::normaliser($this->ville) === self::normaliser($objet->ville);

        return $memeFamille && $memeVille;
    }

    // Nombre d'annonces visibles publiées ce mois-ci qui correspondent (maquette 22)
    public function nbNouvellesAnnonces(): int
    {
        return Objet::visibles()
            ->where('objet.id_partenaire', '!=', $this->id_utilisateur)
            ->where('objet.date_creation', '>=', now()->startOfMonth())
            ->when($this->id_categorie, fn ($requete) => $requete->where('objet.id_categorie', $this->id_categorie))
            ->when($this->ville, fn ($requete) => $requete->where('objet.ville', $this->ville))
            ->count();
    }

    // Ville comparée sans majuscules ni accents (« Tetouan » = « Tétouan »), comme MySQL le fait
    // pour le compteur nbNouvellesAnnonces() (B-08).
    public static function normaliser(?string $ville): string
    {
        return mb_strtolower(Str::ascii(trim((string) $ville)));
    }
}
