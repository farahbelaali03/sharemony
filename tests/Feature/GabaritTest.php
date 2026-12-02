<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
class GabaritTest extends TestCase
{
    use RefreshDatabase;
    // Le visiteur voit le menu visiteur du gabarit commun (maquette D00).
    public function test_visiteur_voit_le_menu_visiteur(): void
    {
        $reponse = $this->get('/');

        $reponse->assertOk();
        $reponse->assertSee('Connexion');
        $reponse->assertSee("S'inscrire", false);
        $reponse->assertSee('Proposer un instrument');
        $reponse->assertDontSee('Déconnexion');
    }

    // Chaque page embarque le jeton CSRF lu par les requêtes asynchrones (S-05).
    public function test_le_gabarit_contient_le_jeton_csrf(): void
    {
        $this->get('/')->assertSee('name="csrf-token"', false);
    }
}
