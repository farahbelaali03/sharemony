<?php

namespace Database\Factories;

use App\Models\Categorie;
use App\Models\Objet;
use App\Models\Utilisateur;
use Illuminate\Database\Eloquent\Factories\Factory;

class ObjetFactory extends Factory
{
    protected $model = Objet::class;

    public function definition(): array
    {
        return [
            'id_partenaire' => Utilisateur::factory()->partenaire(),
            'id_categorie' => Categorie::factory(),
            'titre' => 'Guitare acoustique',
            'marque' => 'Yamaha',
            'description' => 'Très bon état.',
            'etat' => 'bon',
            'prix_jour' => 25,
            'caution' => 100,
            'frais_livraison' => 10,
            'ville' => 'Tétouan',
            'date_debut_dispo' => now()->toDateString(),
            'date_fin_dispo' => now()->addMonths(3)->toDateString(),
            'livraison_possible' => true,

        ];
    }
}
