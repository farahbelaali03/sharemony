<?php

namespace Tests\Feature;

use App\Models\Objet;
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
     * Un administrateur refusé sur une page de membre voit la page 403 (RG-13, S-08).
     */
    public function test_role_refuse_affiche_la_page_403(): void
    {
        Route::middleware(['web', 'auth', 'role:membre'])->get('/page-membre', fn () => 'ok');

        $this->actingAs(Utilisateur::factory()->admin()->create())
            ->get('/page-membre')
            ->assertForbidden()
            ->assertSee('Partition privée.')
            ->assertSee("Vous n'avez pas accès à cette page.", false)
            ->assertSee('Changer de compte');
    }

    /**
     * Réserver sa propre annonce affiche aussi la page 403.
     */
    public function test_reserver_sa_propre_annonce_affiche_la_page_403(): void
    {
        $objet = Objet::factory()->create();

        $this->actingAs($objet->partenaire)
            ->get('/Reservations/reserver/'.$objet->id)
            ->assertForbidden()
            ->assertSee('Partition privée.');
    }

    /**
     * Un visiteur est envoyé vers la connexion, sans page 403.
     */
    public function test_visiteur_est_renvoye_vers_la_connexion(): void
    {
        Route::middleware(['web', 'auth', 'role:membre'])->get('/page-membre', fn () => 'ok');

        $this->get('/page-membre')->assertRedirect('/Utilisateurs/connexion');
    }
}
