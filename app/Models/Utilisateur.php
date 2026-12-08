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

    protected $hidden = ['mot_de_passe'];

    protected function casts(): array
    {
        return [
            'mot_de_passe' => 'hashed',
            'actif' => 'boolean',
            'date_inscription' => 'datetime',
        ];
    }

    public function getAuthPasswordName()
    {
        return 'mot_de_passe';
    }

    // Un membre peut à la fois réserver (client) et publier (partenaire).
    public function estMembre(): bool
    {
        return $this->role === 'membre';
    }

    public function estAdmin(): bool
    {
        return $this->role === 'admin';
    }

    // Vrai si l'objet est une annonce de ce compte.
    public function possede(Objet $objet): bool
    {
        return (int) $objet->id_partenaire === (int) $this->id;
    }

    public function objets()
    {
        return $this->hasMany(Objet::class, 'id_partenaire');
    }

    public function reservations()
    {
        return $this->hasMany(Reservation::class, 'id_client');
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class, 'id_utilisateur');
    }
}
