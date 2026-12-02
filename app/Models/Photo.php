<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Photo extends Model
{
    protected $table = 'photo';

    public $timestamps = false;

    protected $fillable = ['id_objet', 'chemin', 'ordre'];

    public function objet()
    {
        return $this->belongsTo(Objet::class, 'id_objet');
    }
}
