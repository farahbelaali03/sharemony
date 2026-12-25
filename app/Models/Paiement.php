<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Paiement en ligne d'une option premium ou d'une location
class Paiement extends Model
{
    protected $table = 'paiement';

    public $timestamps = false;

    protected $fillable = ['id_utilisateur', 'id_objet', 'id_reservation', 'type', 'duree_jours', 'montant'];

    protected function casts(): array
    {
        return [
            'montant' => 'decimal:2',
            'date_creation' => 'datetime',
            'date_paiement' => 'datetime',
        ];
    }

    public function utilisateur()
    {
        return $this->belongsTo(Utilisateur::class, 'id_utilisateur');
    }

    public function objet()
    {
        return $this->belongsTo(Objet::class, 'id_objet');
    }

    public function reservation()
    {
        return $this->belongsTo(Reservation::class, 'id_reservation');
    }

    // texte affiché sur la page de Stripe et dans l'espace administrateur
    public function libelle(): string
    {
        return $this->type === 'premium'
            ? 'Premium '.$this->duree_jours.' jours : '.$this->objet->titre
            : 'Location : '.$this->objet->titre.', du '.$this->reservation->date_debut->format('d/m/Y')
                .' au '.$this->reservation->date_fin->format('d/m/Y');
    }
}
