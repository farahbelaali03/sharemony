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
        return str_contains($this->message, ' : ') ? strstr($this->message, ' : ', true) : $this->message;
    }

    public function detail(): string
    {
        return str_contains($this->message, ' : ') ? substr(strstr($this->message, ' : '), 3) : '';
    }
}
