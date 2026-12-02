<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Reservation extends Model
{
    use HasFactory;

    protected $table = 'reservation';

    public $timestamps = false;

    // statut absent de fillable volontairement : fixé par le serveur (S-10)
    protected $fillable = [
        'id_objet', 'id_client', 'date_debut', 'date_fin',
        'prix_total', 'livraison', 'adresse_livraison',
    ];

    protected function casts(): array
    {
        return [
            'date_debut' => 'date',
            'date_fin' => 'date',
            'prix_total' => 'decimal:2',
            'livraison' => 'boolean',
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
}
