<?php

namespace App\Models;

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
}
