<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    protected $table = 'notification';

    public $timestamps = false;

    protected $fillable = ['id_utilisateur', 'message', 'lien'];

    protected function casts(): array
    {
        return [
            'lue' => 'boolean',
            'date_creation' => 'datetime',
        ];
    }

    public function utilisateur()
    {
        return $this->belongsTo(Utilisateur::class, 'id_utilisateur');
    }

    // Convention des messages : « Titre : détail ». Le titre est affiché en gras (maquette 21).
    public function titre(): string
    {
        $position = $this->positionSeparateur();

        return $position === null ? $this->message : mb_substr($this->message, 0, $position);
    }

    public function detail(): string
    {
        $position = $this->positionSeparateur();

        return $position === null ? '' : mb_substr($this->message, $position + 3);
    }

    // Place du séparateur « : », seulement s'il vient avant le premier guillemet « : un titre d'annonce
    // qui contient lui-même « : » (« Votre demande pour « Guitare : Fender » est acceptée. ») n'est pas coupé.
    private function positionSeparateur(): ?int
    {
        $separateur = mb_strpos($this->message, ' : ');
        $guillemet = mb_strpos($this->message, '«');

        if ($separateur === false || ($guillemet !== false && $guillemet < $separateur)) {
            return null;
        }

        return $separateur;
    }
}
