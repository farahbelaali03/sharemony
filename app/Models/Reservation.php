<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Reservation extends Model
{
    use HasFactory;

    protected $table = 'reservation';

    public $timestamps = false;

    protected $fillable = [
        'id_objet', 'id_client', 'date_debut', 'date_fin',
        'prix_total', 'livraison', 'adresse_livraison', 'nb_relances',
    ];

    protected function casts(): array
    {
        return [
            'date_debut' => 'date',
            'date_fin' => 'date',
            'prix_total' => 'decimal:2',
            'livraison' => 'boolean',
            'nb_relances' => 'integer',
        ];
    }

    public function objet()
    {
        return $this->belongsTo(Objet::class, 'id_objet');
    }

    public function client()
    {
        return $this->belongsTo(Utilisateur::class, 'id_client');
    }

    public function avis()
    {
        return $this->hasMany(Avis::class, 'id_reservation');
    }

    // paiement en ligne reçu pour cette location (null si elle n'est pas payée)
    public function paiement()
    {
        return $this->hasOne(Paiement::class, 'id_reservation')->where('statut', 'paye');
    }

    public static function chevauche(int $idObjet, CarbonInterface $debut, CarbonInterface $fin): bool
    {
        return self::where('id_objet', $idObjet)
            ->whereIn('statut', ['en_attente', 'confirmee'])
            ->where('date_debut', '<=', $fin->toDateString())
            ->where('date_fin', '>=', $debut->toDateString())
            ->exists();
    }

    // RG-05 : prix calculé côté serveur, en centimes pour éviter les flottants
    public static function calculerPrix(Objet $objet, int $jours, bool $livraison): string
    {
        $centimes = (int) round($objet->prix_jour * 100) * $jours;

        if ($livraison) {
            $centimes += (int) round($objet->frais_livraison * 100);
        }

        return number_format($centimes / 100, 2, '.', '');
    }
}
