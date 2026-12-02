<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Abonnement extends Model
{
    protected $table = 'abonnement';

    public $timestamps = false;

    protected $fillable = ['id_client', 'id_categorie', 'ville'];

    public function client()
    {
        return $this->belongsTo(Utilisateur::class, 'id_client');
    }

    public function categorie()
    {
        return $this->belongsTo(Categorie::class, 'id_categorie');
    }
}
