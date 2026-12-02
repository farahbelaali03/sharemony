<?php

namespace Database\Seeders;

use App\Models\Utilisateur;
use Illuminate\Database\Seeder;

class UtilisateurSeeder extends Seeder
{
    /**
     * Crée les comptes de démonstration : un administrateur, trois partenaires
     * et trois clients dans quatre villes (section 7.4).
     */
    public function run(): void
    {
        // Le modèle hache le mot de passe. MOT_DE_PASSE_DEMO permet d'en choisir un autre en ligne.
        $motDePasse = env('MOT_DE_PASSE_DEMO', 'password1234');

        // surnom, nom, adresse email, rôle, téléphone, adresse, ville
        $comptes = [
            ['Admin', 'Admin', 'admin@sharemony.test', 'admin', '0600000001', '1, avenue Hassan II', 'Tétouan'],
            ['Farah', 'Idrissi', 'farah@sharemony.test', 'partenaire', '0600000002', '8, rue Mhannech', 'Tétouan'],
            ['Souraya', 'Alaoui', 'souraya@sharemony.test', 'partenaire', '0600000003', '24, avenue Mohammed V', 'Tétouan'],
            ['Studio_Nord', 'Tazi', 'studio@sharemony.test', 'partenaire', '0600000004', '5, boulevard Pasteur', 'Tanger'],
            ['Chaimaa', 'El Amrani', 'chaimaa@sharemony.test', 'client', '0600000005', '12, rue Mohammed V', 'Tétouan'],
            ['Amal', 'Benali', 'amal@sharemony.test', 'client', '0600000006', '3, avenue de France', 'Rabat'],
            ['Hiba', 'Chraibi', 'hiba@sharemony.test', 'client', '0600000007', '40, boulevard Zerktouni', 'Casablanca'],
        ];

        foreach ($comptes as [$surnom, $nom, $email, $role, $telephone, $adresse, $ville]) {
            Utilisateur::firstOrCreate(['email' => $email], [
                'surnom' => $surnom,
                'nom' => $nom,
                'mot_de_passe' => $motDePasse,
                'role' => $role,
                'telephone' => $telephone,
                'adresse' => $adresse,
                'ville' => $ville,
                'actif' => true,
            ]);
        }
    }
}
