<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Premium extends Model
{
    protected $table = 'premium';

    public $timestamps = false;

    protected $fillable = ['id_objet', 'duree_jours', 'date_debut', 'date_fin', 'actif'];
    
    // Le type de certaines colonnes
    protected function casts(): array
    {
        return [
            'date_debut' => 'date',
            'date_fin' => 'date',
            'actif' => 'boolean',
        ];
    }

    public function objet()
    {
        return $this->belongsTo(Objet::class, 'id_objet');
    }

    // option premium en cours (date de fin pas encore passée), ou null
    // cherche le premium actif d'une annonce
    public static function enCours(Objet $objet): ?self
    {
        return self::where('id_objet', $objet->id)
            ->where('actif', true)
            ->whereDate('date_fin', '>=', today())
            ->orderByDesc('date_fin')
            ->first();
    }

    // EF-08, RG-12 : activer l'option premium, ou la prolonger si elle est déjà en cours quand le paiement est confirmé
    public static function activer(Objet $objet, int $duree): self
    {
        $premium = self::enCours($objet);

        if ($premium) {
            // déjà premium : on ajoute la durée à la date de fin actuelle
            $premium->date_fin = $premium->date_fin->copy()->addDays($duree);
            $premium->duree_jours = min(255, $premium->duree_jours + $duree);
            $premium->save();
        } else {
            // pas encore premium : à partir d'aujourd'hui
            $premium = self::create([
                'id_objet' => $objet->id,
                'duree_jours' => $duree,
                'date_debut' => today(),
                'date_fin' => today()->addDays($duree),
                'actif' => true,
            ]);
        }

        return $premium;
    }
}
