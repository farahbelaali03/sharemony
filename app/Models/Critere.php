<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

// Critère d'évaluation d'une famille d'instruments (par exemple « Accordage » pour les cordes).
class Critere extends Model
{
    protected $table = 'critere';

    public $timestamps = false;

    protected $fillable = ['id_categorie', 'nom'];

    public function categorie()
    {
        return $this->belongsTo(Categorie::class, 'id_categorie');
    }

    public function notes()
    {
        return $this->hasMany(NoteCritere::class, 'id_critere');
    }

    // Moyenne de chaque critère pour un objet, sur les avis publiés seulement (RG-09, RG-10 : toujours calculée).
    public static function moyennesPourObjet(int $idObjet): Collection
    {
        return static::query()
            ->join('note_critere', 'note_critere.id_critere', '=', 'critere.id')
            ->join('avis', 'avis.id', '=', 'note_critere.id_avis')
            ->join('reservation', 'reservation.id', '=', 'avis.id_reservation')
            ->where('avis.publie', true)
            ->where('reservation.id_objet', $idObjet)
            ->groupBy('critere.id', 'critere.nom')
            ->orderBy('critere.id')
            ->get(['critere.nom', DB::raw('avg(note_critere.note) as moyenne'), DB::raw('count(*) as nombre')]);
    }
}
