<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Categorie extends Model
{
    use HasFactory;

    protected $table = 'categorie';

    public $timestamps = false;

    protected $fillable = ['nom'];

    public function objets()
    {
        return $this->hasMany(Objet::class, 'id_categorie');
    }

    // Critères d'évaluation de la famille (avis personnalisés).
    public function criteres()
    {
        return $this->hasMany(Critere::class, 'id_categorie')->orderBy('id');
    }
}
