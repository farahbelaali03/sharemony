<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Note de 1 à 5 donnée à un critère dans un avis du client.
class NoteCritere extends Model
{
    protected $table = 'note_critere';

    public $timestamps = false;

    protected $fillable = ['id_avis', 'id_critere', 'note'];

    public function avis()
    {
        return $this->belongsTo(Avis::class, 'id_avis');
    }

    public function critere()
    {
        return $this->belongsTo(Critere::class, 'id_critere');
    }
}
