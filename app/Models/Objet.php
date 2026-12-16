<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\Recherchable;

class Objet extends Model
{
    use HasFactory, Recherchable;

    protected $table = 'objet';

    public $timestamps = false;

    protected $fillable = [
        'id_partenaire', 'id_categorie', 'titre', 'marque', 'description', 'etat',
        'prix_jour', 'caution', 'frais_livraison', 'latitude', 'longitude', 'ville',
        'date_debut_dispo', 'date_fin_dispo', 'livraison_possible',
    ];

    protected function casts(): array
    {
        return [
            'prix_jour' => 'decimal:2',
            'caution' => 'decimal:2',
            'frais_livraison' => 'decimal:2',
            'livraison_possible' => 'boolean',
            'date_debut_dispo' => 'date',
            'date_fin_dispo' => 'date',
            'date_creation' => 'datetime',
        ];
    }

    public function partenaire()
    {
        return $this->belongsTo(Utilisateur::class, 'id_partenaire');
    }

    public function categorie()
    {
        return $this->belongsTo(Categorie::class, 'id_categorie');
    }

    public function photos()
    {
        return $this->hasMany(Photo::class, 'id_objet')->orderBy('ordre');
    }

    public function premiums()
    {
        return $this->hasMany(Premium::class, 'id_objet');
    }

    // demande premium pas encore traitée par l'administration (une seule à la fois)
    public function demandePremiumEnAttente()
    {
        return $this->hasOne(DemandePremium::class, 'id_objet')->where('statut', 'en_attente');
    }

    public function reservations()
    {
        return $this->hasMany(Reservation::class, 'id_objet');
    }
}
