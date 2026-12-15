<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

class Avis extends Model
{
    protected $table = 'avis';

    public $timestamps = false;

    protected $fillable = [
        'id_reservation', 'id_auteur', 'type', 'note_etat',
        'note_sympathie', 'commentaire', 'publie',
    ];

    protected function casts(): array
    {
        return [
            'publie' => 'boolean',
            'date_avis' => 'datetime',
        ];
    }

    public function reservation()
    {
        return $this->belongsTo(Reservation::class, 'id_reservation');
    }

    public function auteur()
    {
        return $this->belongsTo(Utilisateur::class, 'id_auteur');
    }

    // Notes par critère données par le client (vide pour l'avis du propriétaire).
    public function notesCriteres()
    {
        return $this->hasMany(NoteCritere::class, 'id_avis');
    }

    // Délai pour donner son avis : une semaine après la fin de la location (RG-09).
    public const DELAI_JOURS = 7;

    // Premier jour où l'on ne peut plus évaluer ; les avis en attente sont alors publiés.
    public static function dateLimite(Reservation $reservation): CarbonInterface
    {
        return $reservation->date_fin->copy()->startOfDay()->addDays(self::DELAI_JOURS);
    }
}
