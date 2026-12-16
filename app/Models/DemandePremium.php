<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Demande d'option premium, en attente de la décision de l'administration (EF-08)
class DemandePremium extends Model
{
    protected $table = 'demande_premium';

    public $timestamps = false;

    protected $fillable = ['id_objet', 'duree_jours'];

    protected function casts(): array
    {
        return [
            'date_demande' => 'datetime',
        ];
    }

    public function objet()
    {
        return $this->belongsTo(Objet::class, 'id_objet');
    }
}
