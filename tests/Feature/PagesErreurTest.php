<?php

namespace Tests\Feature;

use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PagesErreurTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Une adresse inconnue affiche la page 404 du gabarit, sans détail technique (S-12).
     */
    public function test_adresse_inconnue_affiche_la_page_404(): void
    {
        $this->get('/adresse-inconnue')
            ->assertNotFound()
            ->assertSee('Fausse note.')
            ->assertSee('Rechercher un instrument');
    }

    /**
     * Un client refusé sur une page de partenaire voit la page 403 (RG-13, S-08).
     */
    public function test_role_refuse_affiche_la_page_403(): void
    {
        Route::middleware(['web', 'auth', 'role:partenaire'])->get('/page-partenaire', fn () => 'ok');

        $this->actingAs(Utilisateur::factory()->create())
            ->get('/page-partenaire')
            ->assertForbidden()
            ->assertSee('Partition privée.')
            ->assertSee('Changer de compte');
    }

    /**
     * Un visiteur est envoyé vers la connexion, sans page 403.
     */
    public function test_visiteur_est_renvoye_vers_la_connexion(): void
    {
        Route::middleware(['web', 'auth', 'role:partenaire'])->get('/page-partenaire', fn () => 'ok');

        $this->get('/page-partenaire')->assertRedirect('/Utilisateurs/connexion');
    }
}
