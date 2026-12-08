<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Remplit la base de démonstration (section 7.4).
     */
    public function run(): void
    {
        $this->call([
            CategorieSeeder::class,
            UtilisateurSeeder::class,
            ObjetSeeder::class,
            PremiumSeeder::class,
            ReservationSeeder::class,
            MessageSeeder::class,
            NotificationSeeder::class,
        ]);
    }
}
