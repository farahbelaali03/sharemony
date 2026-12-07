<?php

namespace Tests\Feature;

use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GabaritTest extends TestCase
{
    use RefreshDatabase;

    // Le visiteur voit le menu visiteur du gabarit commun (maquette D00).
    public function test_visiteur_voit_le_menu_visiteur(): void
    {
        $reponse = $this->get('/');

        $reponse->assertOk();
        $reponse->assertSee('Se connecter');
        $reponse->assertSee("S'inscrire", false);
        $reponse->assertSee('Proposer un instrument');
        $reponse->assertDontSee('Déconnexion');
    }

    // Un membre connecté voit à la fois son espace de location et son espace d'annonces.
    public function test_membre_voit_un_menu_unique(): void
    {
        $this->actingAs(Utilisateur::factory()->create())->get('/')
            ->assertOk()
            ->assertSee('Mes réservations')
            ->assertSee('Mes annonces')
            ->assertSee('Demandes reçues')
            ->assertSee('+ Publier');
    }

    // Chaque page embarque le jeton CSRF lu par les requêtes asynchrones (S-05).
    public function test_le_gabarit_contient_le_jeton_csrf(): void
    {
        $this->get('/')->assertSee('name="csrf-token"', false);
    }
}