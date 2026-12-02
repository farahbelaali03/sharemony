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
            'date_envoi' => 'datetime',
        ];
    }

    public function utilisateur()
    {
        return $this->belongsTo(Utilisateur::class, 'id_utilisateur');
    }
}
