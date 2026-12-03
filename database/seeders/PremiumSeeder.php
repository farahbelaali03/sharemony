<?php

namespace Database\Seeders;

use App\Models\Objet;
use App\Models\Premium;
use Illuminate\Database\Seeder;

class PremiumSeeder extends Seeder
{
    /**
     * Met quatre annonces en premium pendant 30 jours
     * pour remplir la section « À la une » de l'accueil.
     */
    public function run(): void
    {
        $titres = ['Guitare classique', 'Saxophone alto', 'Oud oriental', 'Darbouka peinte'];

        foreach ($titres as $titre) {
            $objet = Objet::where('titre', $titre)->where('statut', 'active')->first();

            if (! $objet) {
                continue;
            }

            // une seule option par annonce, même si on relance le seeder
            Premium::firstOrCreate(
                ['id_objet' => $objet->id, 'actif' => true],
                [
                    'duree_jours' => 30,
                    'date_debut' => today(),
                    'date_fin' => today()->addDays(30),
                ]
            );
        }
    }
}