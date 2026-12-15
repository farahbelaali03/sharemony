<?php

namespace Database\Seeders;

use App\Models\Categorie;
use App\Models\Critere;
use Illuminate\Database\Seeder;

class CritereSeeder extends Seeder
{
    /**
     * Critères d'évaluation de chaque famille : des données de base comme les catégories,
     * donc créées aussi en production. Les catégories doivent exister (CategorieSeeder).
     */
    public function run(): void
    {
        $criteres = [
            'Cordes' => ['État des cordes', 'Accordage'],
            'Vents' => ['Embouchure', 'Étanchéité'],
            'Percussions' => ['Peaux', 'Cymbales'],
            'Claviers' => ['Touches', 'Sons'],
            'Instruments traditionnels' => ['État de la peau ou des cordes', 'Justesse du son'],
            'Sonorisation et DJ' => ['Qualité du son', 'Branchements'],
        ];

        foreach ($criteres as $nomCategorie => $noms) {
            $categorie = Categorie::where('nom', $nomCategorie)->firstOrFail();

            foreach ($noms as $nom) {
                Critere::firstOrCreate(['id_categorie' => $categorie->id, 'nom' => $nom]);
            }
        }
    }
}
