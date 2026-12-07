<?php

namespace Database\Seeders;

use App\Models\Categorie;
use Illuminate\Database\Seeder;

class CategorieSeeder extends Seeder
{
    /**
     * Crée les six familles d'instruments (section 7.4).
     */
    public function run(): void
    {
        $noms = [
            'Cordes',
            'Vents',
            'Percussions',
            'Claviers',
            'Instruments traditionnels',
            'Sonorisation et DJ',
        ];

        foreach ($noms as $nom) {
            Categorie::firstOrCreate(['nom' => $nom]);
        }
    }
}
