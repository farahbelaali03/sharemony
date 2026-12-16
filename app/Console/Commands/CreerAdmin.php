<?php

namespace App\Console\Commands;

use App\Models\Utilisateur;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * Crée le compte administrateur avec une vraie adresse email.
 * Sur le serveur : php artisan sharemony:creer-admin
 * (l'adresse et le mot de passe sont demandés, rien n'est écrit dans le code)
 */
class CreerAdmin extends Command
{
    protected $signature = 'sharemony:creer-admin';

    protected $description = 'Crée le compte administrateur (adresse email réelle demandée au clavier)';

    public function handle(): int
    {
        $email = trim((string) $this->ask('Adresse email de l\'administrateur'));
        $motDePasse = (string) $this->secret('Mot de passe (8 caractères minimum)');

        $validation = Validator::make(
            ['email' => $email, 'mot_de_passe' => $motDePasse],
            [
                'email' => ['required', 'email', 'max:255', 'unique:utilisateur,email'],
                'mot_de_passe' => ['required', 'string', 'min:8'],
            ]
        );

        if ($validation->fails()) {
            foreach ($validation->errors()->all() as $erreur) {
                $this->error($erreur);
            }

            return self::FAILURE;
        }

        Utilisateur::create([
            'email' => $email,
            'mot_de_passe' => $motDePasse,
            'role' => 'admin',
            'surnom' => 'Admin',
            'prenom' => 'Sharemony',
            'nom' => 'Admin',
            'actif' => true,
        ]);

        $this->info('Compte administrateur créé pour '.$email);

        return self::SUCCESS;
    }
}
