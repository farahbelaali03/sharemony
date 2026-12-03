<?php

namespace Database\Seeders;

use App\Models\Utilisateur;
use Illuminate\Database\Seeder;

class UtilisateurSeeder extends Seeder
{
    /**
     * Crée les comptes de démonstration : un administrateur et six membres
     * dans quatre villes (section 7.4). Chaque membre peut louer et publier.
     */
    public function run(): void
    {
        // Le modèle hache le mot de passe. MOT_DE_PASSE_DEMO permet d'en choisir un autre en ligne.
        $motDePasse = env('MOT_DE_PASSE_DEMO', 'password1234');

        // surnom, prénom, nom, adresse email, rôle, téléphone, adresse, ville
        $comptes = [
            ['Admin', 'Sharemony', 'Admin', 'admin@sharemony.test', 'admin', '0600000001', '1, avenue Hassan II', 'Tétouan'],
            ['Farah', 'Farah', 'Idrissi', 'farah@sharemony.test', 'membre', '0600000002', '8, rue Mhannech', 'Tétouan'],
            ['Souraya', 'Souraya', 'Alaoui', 'souraya@sharemony.test', 'membre', '0600000003', '24, avenue Mohammed V', 'Tétouan'],
            ['Studio_Nord', 'Youssef', 'Tazi', 'studio@sharemony.test', 'membre', '0600000004', '5, boulevard Pasteur', 'Tanger'],
            ['Chaimaa', 'Chaimaa', 'El Amrani', 'chaimaa@sharemony.test', 'membre', '0600000005', '12, rue Mohammed V', 'Tétouan'],
            ['Amal', 'Amal', 'Benali', 'amal@sharemony.test', 'membre', '0600000006', '3, avenue de France', 'Rabat'],
            ['Hiba', 'Hiba', 'Chraibi', 'hiba@sharemony.test', 'membre', '0600000007', '40, boulevard Zerktouni', 'Casablanca'],
        ];

        foreach ($comptes as [$surnom, $prenom, $nom, $email, $role, $telephone, $adresse, $ville]) {
            Utilisateur::firstOrCreate(['email' => $email], [
                'surnom' => $surnom,
                'prenom' => $prenom,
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