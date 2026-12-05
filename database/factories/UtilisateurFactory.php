<?php

namespace Database\Factories;

use App\Models\Utilisateur;
use Illuminate\Database\Eloquent\Factories\Factory;

class UtilisateurFactory extends Factory
{
    protected $model = Utilisateur::class;

    public function definition(): array
    {
        return [
            'surnom' => fake()->unique()->userName(),
            'nom' => fake()->lastName(),
            'prenom' => fake()->firstName(),
            'email' => fake()->unique()->safeEmail(),
            'mot_de_passe' => 'password1234', // haché automatiquement par le cast
            'role' => 'membre',
            'ville' => 'Tétouan',
            'actif' => true,
        ];
    }

    public function partenaire(): static
    {
        return $this->state(['role' => 'membre']);
    }

    public function admin(): static
    {
        return $this->state(['role' => 'admin']);
    }
}
