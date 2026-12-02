<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Premium extends Model
{
    protected $table = 'premium';

    public $timestamps = false;

    protected $fillable = ['id_objet', 'duree_jours', 'date_debut', 'date_fin', 'actif'];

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
}
