<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Utilisateur extends Authenticatable
{
    use HasFactory;

    protected $table = 'utilisateur';

    public $timestamps = false;

    protected $fillable = ['email', 'mot_de_passe', 'role', 'surnom', 'prenom', 'nom', 'telephone', 'adresse', 'ville', 'actif'];

    protected $hidden = ['mot_de_passe', 'code_2fa'];

    protected function casts(): array
    {
        return [
            'mot_de_passe' => 'hashed',
            'code_2fa_expire' => 'datetime',
            'actif' => 'boolean',
            'date_inscription' => 'datetime',
        ];
    }

    public function getAuthPasswordName()
    {
        return 'mot_de_passe';
    }

    public function estPartenaire(): bool
    {
        return $this->role === 'partenaire';
    }

    public function estClient(): bool
    {
        return $this->role === 'client';
    }

    public function objets()
    {
        return $this->hasMany(Objet::class, 'id_partenaire');
    }

    public function reservations()
    {
        return $this->hasMany(Reservation::class, 'id_client');
    }
}
