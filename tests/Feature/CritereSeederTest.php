<?php

namespace Tests\Feature;

use App\Models\Categorie;
use App\Models\Critere;
use App\Models\NoteCritere;
use App\Models\Utilisateur;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Les critères d'évaluation sont des données de base : présents aussi en ligne.
class CritereSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_en_production_on_cree_les_categories_et_leurs_criteres_mais_pas_les_comptes(): void
    {
        $this->app['env'] = 'production';

        // appel direct : la commande db:seed demande une confirmation en production
        $this->app->make(DatabaseSeeder::class)->setContainer($this->app)->run();

        $this->assertSame(6, Categorie::count());
        $this->assertSame(0, Utilisateur::count());
        foreach (Categorie::with('criteres')->get() as $categorie) {
            $this->assertGreaterThanOrEqual(2, $categorie->criteres->count(), $categorie->nom);
        }
    }

    public function test_relancer_le_seeder_ne_cree_pas_de_doublon(): void
    {
        $this->seed(DatabaseSeeder::class);
        $total = Critere::count();

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($total, Critere::count());
    }

    public function test_les_donnees_de_demonstration_ont_des_notes_par_critere(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertGreaterThan(0, NoteCritere::count());
    }
}
