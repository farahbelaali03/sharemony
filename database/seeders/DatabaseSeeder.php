<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Remplit la base de démonstration (section 7.4).
     * En ligne (APP_ENV=production) on ne crée que les catégories et leurs critères d'évaluation :
     * les comptes et les annonces sont ceux des vrais utilisateurs.
     */
    public function run(): void
    {
        $this->call([CategorieSeeder::class, CritereSeeder::class]);

        if (app()->environment('production')) {
            return;
        }

        $this->call([
            UtilisateurSeeder::class,
            ObjetSeeder::class,
            PremiumSeeder::class,
            ReservationSeeder::class,
            MessageSeeder::class,
            NotificationSeeder::class,
        ]);
    }
}
