<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    protected $table = 'message';

    public $timestamps = false;

    protected $fillable = ['id_objet', 'id_expediteur', 'id_destinataire', 'contenu'];

    protected function casts(): array
    {
        return [
            'lu' => 'boolean',
            'date_envoi' => 'datetime',
        ];
    }

    public function objet()
    {
        return $this->belongsTo(Objet::class, 'id_objet');
    }

    public function expediteur()
    {
        return $this->belongsTo(Utilisateur::class, 'id_expediteur');
    }

    public function destinataire()
    {
        return $this->belongsTo(Utilisateur::class, 'id_destinataire');
    }
}
