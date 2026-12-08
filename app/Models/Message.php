<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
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

    // Messages échangés entre deux personnes au sujet d'une annonce, dans les deux sens.
    public function scopeConversation(Builder $requete, int $idObjet, int $idA, int $idB): Builder
    {
        return $requete->where('id_objet', $idObjet)
            ->where(fn ($q) => $q
                ->where(fn ($q2) => $q2->where('id_expediteur', $idA)->where('id_destinataire', $idB))
                ->orWhere(fn ($q2) => $q2->where('id_expediteur', $idB)->where('id_destinataire', $idA)));
    }
}
