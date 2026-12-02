<?php

namespace Database\Seeders;

use App\Models\Categorie;
use App\Models\Objet;
use App\Models\Utilisateur;
use Illuminate\Database\Seeder;
use Illuminate\Http\File;
use Illuminate\Support\Facades\Storage;

class ObjetSeeder extends Seeder
{
    /**
     * Crée vingt annonces dans quatre villes, dont deux archivées,
     * avec une à trois photos chacune (section 7.4, RG-11).
     */
    public function run(): void
    {
        $partenaires = Utilisateur::where('role', 'partenaire')->pluck('id', 'surnom');
        $categories = Categorie::pluck('id', 'nom');

        foreach ($this->annonces() as $annonce) {
            $objet = Objet::firstOrCreate(
                ['id_partenaire' => $partenaires[$annonce['partenaire']], 'titre' => $annonce['titre']],
                [
                    'id_categorie' => $categories[$annonce['categorie']],
                    'marque' => $annonce['marque'],
                    'description' => $annonce['description'],
                    'etat' => $annonce['etat'],
                    'prix_jour' => $annonce['prix'],
                    'caution' => $annonce['caution'],
                    'livraison_possible' => $annonce['livraison'] !== null,
                    'frais_livraison' => $annonce['livraison'] ?? 0,
                    'ville' => $annonce['ville'],
                    'latitude' => $annonce['position'][0],
                    'longitude' => $annonce['position'][1],
                    'date_debut_dispo' => today()->subMonth(),
                    'date_fin_dispo' => today()->addMonths(6),
                ]
            );

            // Base déjà remplie : l'annonce et ses photos existent.
            if (! $objet->wasRecentlyCreated) {
                continue;
            }

            // Le statut n'est pas modifiable en masse (S-10).
            if ($annonce['archivee'] ?? false) {
                $objet->statut = 'archivee';
                $objet->save();
            }

            $this->ajouterPhotos($objet, $annonce['photos']);
        }
    }

    /**
     * Copie les photos hors du dossier public, sous un nom aléatoire (section 8.3).
     *
     * @param  list<string>  $photos
     */
    private function ajouterPhotos(Objet $objet, array $photos): void
    {
        $dossier = 'photos/'.$objet->id;
        Storage::disk('local')->deleteDirectory($dossier);

        foreach ($photos as $position => $photo) {
            $objet->photos()->create([
                'chemin' => Storage::disk('local')->putFile($dossier, new File(database_path("seeders/photos/{$photo}.jpg"))),
                'ordre' => $position + 1,
            ]);
        }
    }

    /**
     * Données fixes des annonces ; « livraison » vaut null quand elle n'est pas proposée.
     *
     * @return list<array<string, mixed>>
     */
    private function annonces(): array
    {
        return [
            [
                'partenaire' => 'Farah', 'categorie' => 'Cordes',
                'titre' => 'Violon Stentor 4/4', 'marque' => 'Stentor',
                'description' => 'Violon complet avec archet, étui rigide et colophane. Cordes neuves. Idéal pour un élève ou un concert.',
                'etat' => 'tres_bon', 'prix' => 60, 'caution' => 800, 'livraison' => 25,
                'ville' => 'Tétouan', 'position' => [35.5668, -5.3562],
                'photos' => ['violon', 'violon-detail'],
            ],
            [
                'partenaire' => 'Farah', 'categorie' => 'Cordes',
                'titre' => 'Violoncelle d\'étude 3/4', 'marque' => 'Stentor',
                'description' => 'Violoncelle 3/4 avec archet et housse matelassée. Son rond et chaleureux.',
                'etat' => 'tres_bon', 'prix' => 110, 'caution' => 1500, 'livraison' => 40,
                'ville' => 'Tétouan', 'position' => [35.564, -5.362],
                'photos' => ['violoncelle', 'violoncelle-detail'],
            ],
            [
                'partenaire' => 'Farah', 'categorie' => 'Vents',
                'titre' => 'Saxophone alto', 'marque' => 'Yamaha',
                'description' => 'Saxophone alto révisé, avec bec, anches et étui. Parfait pour un concert.',
                'etat' => 'bon', 'prix' => 80, 'caution' => 1200, 'livraison' => 30,
                'ville' => 'Tétouan', 'position' => [35.5655, -5.359],
                'photos' => ['saxophone', 'saxophone-detail'],
            ],
            [
                'partenaire' => 'Farah', 'categorie' => 'Cordes',
                'titre' => 'Violon d\'étude 3/4', 'marque' => 'Stentor',
                'description' => 'Violon 3/4 pour débuter, avec archet et étui souple.',
                'etat' => 'use', 'prix' => 35, 'caution' => 400, 'livraison' => null,
                'ville' => 'Tétouan', 'position' => [35.5661, -5.3575],
                'photos' => ['violon-detail'],
                'archivee' => true,
            ],
            [
                'partenaire' => 'Souraya', 'categorie' => 'Cordes',
                'titre' => 'Guitare classique', 'marque' => 'Alhambra',
                'description' => 'Guitare classique à cordes nylon, avec housse et accordeur.',
                'etat' => 'tres_bon', 'prix' => 45, 'caution' => 500, 'livraison' => 20,
                'ville' => 'Tétouan', 'position' => [35.5722, -5.3722],
                'photos' => ['guitare-classique', 'guitare-classique-detail'],
            ],
            [
                'partenaire' => 'Souraya', 'categorie' => 'Instruments traditionnels',
                'titre' => 'Oud oriental', 'marque' => null,
                'description' => 'Oud à onze cordes, rosaces ajourées, livré avec sa plume et une housse.',
                'etat' => 'tres_bon', 'prix' => 90, 'caution' => 1000, 'livraison' => 30,
                'ville' => 'Tétouan', 'position' => [35.5746, -5.369],
                'photos' => ['oud', 'oud-detail'],
            ],
            [
                'partenaire' => 'Souraya', 'categorie' => 'Percussions',
                'titre' => 'Darbouka peinte', 'marque' => null,
                'description' => 'Darbouka en céramique peinte à la main, pour un mariage ou une soirée.',
                'etat' => 'bon', 'prix' => 30, 'caution' => 200, 'livraison' => 15,
                'ville' => 'Tétouan', 'position' => [35.571, -5.3665],
                'photos' => ['darbouka'],
            ],
            [
                'partenaire' => 'Souraya', 'categorie' => 'Claviers',
                'titre' => 'Clavier Korg Triton', 'marque' => 'Korg',
                'description' => 'Clavier USB 49 touches avec pads et câble.',
                'etat' => 'bon', 'prix' => 80, 'caution' => 900, 'livraison' => 25,
                'ville' => 'Tétouan', 'position' => [35.5735, -5.364],
                'photos' => ['clavier', 'clavier-detail'],
            ],
            [
                'partenaire' => 'Souraya', 'categorie' => 'Cordes',
                'titre' => 'Guitare folk', 'marque' => 'Martin',
                'description' => 'Guitare folk à cordes acier, son ample, livrée avec une housse.',
                'etat' => 'tres_bon', 'prix' => 40, 'caution' => 500, 'livraison' => 20,
                'ville' => 'Tétouan', 'position' => [35.57, -5.37],
                'photos' => ['guitare-folk', 'guitare-folk-detail'],
            ],
            [
                'partenaire' => 'Souraya', 'categorie' => 'Percussions',
                'titre' => 'Djembé', 'marque' => null,
                'description' => 'Djembé en bois avec peau de chèvre, hauteur 60 cm.',
                'etat' => 'bon', 'prix' => 35, 'caution' => 250, 'livraison' => null,
                'ville' => 'Tétouan', 'position' => [35.5728, -5.371],
                'photos' => ['djembe'],
                'archivee' => true,
            ],
            [
                'partenaire' => 'Studio_Nord', 'categorie' => 'Instruments traditionnels',
                'titre' => 'Oud d\'étude', 'marque' => null,
                'description' => 'Oud léger pour débuter, avec plume et méthode.',
                'etat' => 'bon', 'prix' => 60, 'caution' => 600, 'livraison' => 25,
                'ville' => 'Tanger', 'position' => [35.7721, -5.8087],
                'photos' => ['oud-detail', 'oud'],
            ],
            [
                'partenaire' => 'Studio_Nord', 'categorie' => 'Vents',
                'titre' => 'Clarinette en si bémol', 'marque' => 'Buffet Crampon',
                'description' => 'Clarinette en si bémol, tampons neufs, avec anches et mallette.',
                'etat' => 'tres_bon', 'prix' => 50, 'caution' => 700, 'livraison' => 20,
                'ville' => 'Tanger', 'position' => [35.769, -5.815],
                'photos' => ['clarinette', 'clarinette-detail'],
            ],
            [
                'partenaire' => 'Studio_Nord', 'categorie' => 'Sonorisation et DJ',
                'titre' => 'Micro de scène avec pied', 'marque' => null,
                'description' => 'Micro dynamique avec pied réglable et câble XLR de 5 m.',
                'etat' => 'bon', 'prix' => 20, 'caution' => 150, 'livraison' => 15,
                'ville' => 'Tanger', 'position' => [35.7645, -5.811],
                'photos' => ['micro-scene'],
            ],
            [
                'partenaire' => 'Studio_Nord', 'categorie' => 'Claviers',
                'titre' => 'Clavier maître 49 touches', 'marque' => 'Korg',
                'description' => 'Clavier maître pour home studio, livré avec son câble USB.',
                'etat' => 'neuf', 'prix' => 70, 'caution' => 800, 'livraison' => null,
                'ville' => 'Tanger', 'position' => [35.776, -5.804],
                'photos' => ['clavier-detail', 'clavier'],
            ],
            [
                'partenaire' => 'Studio_Nord', 'categorie' => 'Claviers',
                'titre' => 'Piano numérique 88 touches', 'marque' => 'Yamaha',
                'description' => 'Piano numérique à toucher lourd, avec support et pédale.',
                'etat' => 'tres_bon', 'prix' => 120, 'caution' => 2000, 'livraison' => 80,
                'ville' => 'Rabat', 'position' => [34.0132, -6.8326],
                'photos' => ['piano'],
            ],
            [
                'partenaire' => 'Studio_Nord', 'categorie' => 'Instruments traditionnels',
                'titre' => 'Qanoun', 'marque' => null,
                'description' => 'Qanoun décoré, accordé avant la location, livré avec ses plectres.',
                'etat' => 'tres_bon', 'prix' => 100, 'caution' => 1200, 'livraison' => 40,
                'ville' => 'Rabat', 'position' => [34.0209, -6.8416],
                'photos' => ['qanoun', 'qanoun-detail'],
            ],
            [
                'partenaire' => 'Studio_Nord', 'categorie' => 'Cordes',
                'titre' => 'Guitare folk de scène', 'marque' => 'Martin',
                'description' => 'Guitare folk avec sangle et capodastre, prête à jouer.',
                'etat' => 'bon', 'prix' => 50, 'caution' => 600, 'livraison' => 25,
                'ville' => 'Rabat', 'position' => [34.0085, -6.85],
                'photos' => ['guitare-folk-detail', 'guitare-folk'],
            ],
            [
                'partenaire' => 'Studio_Nord', 'categorie' => 'Sonorisation et DJ',
                'titre' => 'Contrôleur DJ et table de mixage', 'marque' => 'Pioneer DJ',
                'description' => 'Contrôleur deux voies avec table de mixage intégrée et câbles.',
                'etat' => 'tres_bon', 'prix' => 150, 'caution' => 2500, 'livraison' => 60,
                'ville' => 'Casablanca', 'position' => [33.5892, -7.63],
                'photos' => ['controleur-dj', 'controleur-dj-detail'],
            ],
            [
                'partenaire' => 'Studio_Nord', 'categorie' => 'Sonorisation et DJ',
                'titre' => 'Micro Shure SM58', 'marque' => 'Shure',
                'description' => 'Micro voix Shure SM58 avec pince et câble XLR.',
                'etat' => 'tres_bon', 'prix' => 25, 'caution' => 200, 'livraison' => 15,
                'ville' => 'Casablanca', 'position' => [33.5731, -7.5898],
                'photos' => ['micro-sm58'],
            ],
            [
                'partenaire' => 'Studio_Nord', 'categorie' => 'Percussions',
                'titre' => 'Caisse claire', 'marque' => 'Ludwig',
                'description' => 'Caisse claire rouge avec une paire de balais.',
                'etat' => 'bon', 'prix' => 40, 'caution' => 350, 'livraison' => 20,
                'ville' => 'Casablanca', 'position' => [33.5805, -7.612],
                'photos' => ['caisse-claire'],
            ],
        ];
    }
}
