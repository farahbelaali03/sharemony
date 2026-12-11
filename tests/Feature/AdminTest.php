<?php

namespace Tests\Feature;

use App\Models\Categorie;
use App\Models\Objet;
use App\Models\Premium;
use App\Models\Reservation;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Utilisateur
    {
        return Utilisateur::factory()->admin()->create();
    }

    public function test_un_membre_recoit_403_sur_l_administration(): void
    {
        $membre = Utilisateur::factory()->create();

        $this->actingAs($membre)->get('/Admin')->assertForbidden();
        $this->actingAs($membre)->get('/Admin/categories')->assertForbidden();
        $this->actingAs($membre)->post('/Admin/categories', ['nom' => 'Cuivres'])->assertForbidden();
        $this->assertDatabaseMissing('categorie', ['nom' => 'Cuivres']);
    }

    public function test_un_visiteur_est_renvoye_vers_la_connexion(): void
    {
        $this->get('/Admin')->assertRedirect('/Utilisateurs/connexion');
    }

    public function test_l_admin_voit_le_tableau_de_bord_et_le_menu(): void
    {
        $this->actingAs($this->admin())->get('/Admin')
            ->assertOk()
            ->assertSee('Administration')
            ->assertSee('Catégories')
            ->assertSee('Utilisateurs');
    }

    public function test_ajouter_et_renommer_une_categorie(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/Admin/categories', ['nom' => '  Cuivres '])
            ->assertRedirect('/Admin/categories');
        $categorie = Categorie::where('nom', 'Cuivres')->first();
        $this->assertNotNull($categorie);

        $this->actingAs($admin)->post('/Admin/categories/modifier/'.$categorie->id, ['nom' => 'Cuivres et vents'])
            ->assertRedirect('/Admin/categories');
        $this->assertSame('Cuivres et vents', $categorie->fresh()->nom);
    }

    public function test_une_categorie_en_double_est_refusee(): void
    {
        Categorie::create(['nom' => 'Cordes']);

        $this->actingAs($this->admin())->post('/Admin/categories', ['nom' => 'Cordes'])
            ->assertSessionHasErrors('nom');
        $this->assertSame(1, Categorie::where('nom', 'Cordes')->count());
    }

    public function test_renommer_avec_le_meme_nom_est_accepte(): void
    {
        $categorie = Categorie::create(['nom' => 'Cordes']);

        $this->actingAs($this->admin())->post('/Admin/categories/modifier/'.$categorie->id, ['nom' => 'Cordes'])
            ->assertSessionHasNoErrors();
    }

    public function test_suppression_refusee_si_la_categorie_est_utilisee(): void
    {
        $objet = Objet::factory()->create();
        $categorie = $objet->categorie;

        $this->actingAs($this->admin())->post('/Admin/categories/supprimer/'.$categorie->id)
            ->assertSessionHas('erreur');
        $this->assertDatabaseHas('categorie', ['id' => $categorie->id]);
    }

    public function test_suppression_d_une_categorie_vide(): void
    {
        $categorie = Categorie::create(['nom' => 'Percussions']);

        $this->actingAs($this->admin())->post('/Admin/categories/supprimer/'.$categorie->id)
            ->assertSessionHas('succes');
        $this->assertDatabaseMissing('categorie', ['id' => $categorie->id]);
    }

    public function test_desactiver_un_compte_bloque_la_connexion(): void
    {
        $membre = Utilisateur::factory()->create(['email' => 'membre@test.ma']);

        $this->actingAs($this->admin())->post('/Admin/utilisateurs/activer/'.$membre->id)
            ->assertSessionHas('succes');
        $this->assertFalse($membre->fresh()->actif);

        auth()->logout();
        $this->post('/Utilisateurs/connexion', ['email' => 'membre@test.ma', 'mot_de_passe' => 'password1234']);
        $this->assertGuest();
    }

    public function test_reactiver_un_compte(): void
    {
        $membre = Utilisateur::factory()->create(['actif' => false]);

        $this->actingAs($this->admin())->post('/Admin/utilisateurs/activer/'.$membre->id);

        $this->assertTrue($membre->fresh()->actif);
    }

    public function test_l_admin_ne_peut_pas_se_desactiver(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/Admin/utilisateurs/activer/'.$admin->id)
            ->assertSessionHas('erreur');
        $this->assertTrue($admin->fresh()->actif);
    }

    public function test_recherche_d_un_utilisateur_par_email(): void
    {
        Utilisateur::factory()->create(['email' => 'amine@test.ma', 'surnom' => 'amine']);
        Utilisateur::factory()->create(['email' => 'sara@test.ma', 'surnom' => 'sara']);

        $this->actingAs($this->admin())->get('/Admin/utilisateurs?email=amine')
            ->assertOk()
            ->assertSee('amine@test.ma')
            ->assertDontSee('sara@test.ma');
    }

    public function test_retirer_une_annonce(): void
    {
        $objet = Objet::factory()->create(['titre' => 'Violon Stentor']);
        Premium::create([
            'id_objet' => $objet->id, 'duree_jours' => 7,
            'date_debut' => today(), 'date_fin' => today()->addDays(7), 'actif' => true,
        ]);

        // avant : l'annonce est trouvée par la recherche
        $this->get('/Recherche/filtrer?ville=Tétouan')->assertSee('Violon Stentor');

        $this->actingAs($this->admin())
            ->post('/Admin/objets/retirer/'.$objet->id, ['raison' => 'Photos sans rapport avec l\'instrument'])
            ->assertSessionHas('succes');

        $this->assertSame('retiree', $objet->fresh()->statut);
        $this->assertDatabaseHas('notification', [
            'id_utilisateur' => $objet->id_partenaire,
            'lien' => '/Objets/mesAnnonces?onglet=archivees',
        ]);
        $this->assertDatabaseHas('premium', ['id_objet' => $objet->id, 'actif' => false]);

        // plus visible pour les visiteurs
        auth()->logout();
        $this->get('/Annonces/'.$objet->id)->assertNotFound();
        $this->get('/Recherche/filtrer?ville=Tétouan')->assertDontSee('Violon Stentor');

        // le propriétaire la retrouve dans ses annonces archivées
        $this->actingAs($objet->partenaire)->get('/Objets/mesAnnonces?onglet=archivees')
            ->assertOk()
            ->assertSee('Violon Stentor')
            ->assertSee('Retirée par l\'administration', false);
    }

    public function test_retirer_sans_raison_est_refuse(): void
    {
        $objet = Objet::factory()->create();

        $this->actingAs($this->admin())->post('/Admin/objets/retirer/'.$objet->id, ['raison' => ''])
            ->assertSessionHasErrors('raison');
        $this->assertSame('active', $objet->fresh()->statut);
    }

    public function test_liste_des_annonces_filtree_par_statut(): void
    {
        Objet::factory()->create(['titre' => 'Piano en ligne']);
        $retiree = Objet::factory()->create(['titre' => 'Batterie retirée']);
        $retiree->statut = 'retiree';
        $retiree->save();

        $this->actingAs($this->admin())->get('/Admin/objets?statut=retiree')
            ->assertOk()
            ->assertSee('Batterie retirée')
            ->assertDontSee('Piano en ligne');
    }

    public function test_retirer_une_annonce_refuse_les_demandes_en_attente(): void
    {
        $objet = Objet::factory()->create();
        $client = Utilisateur::factory()->create();
        $demande = Reservation::create([
            'id_objet' => $objet->id,
            'id_client' => $client->id,
            'date_debut' => today()->addDays(5),
            'date_fin' => today()->addDays(7),
            'prix_total' => 90,
        ]);
        $demande->statut = 'en_attente';
        $demande->save();

        $this->actingAs($this->admin())
            ->post('/Admin/objets/retirer/'.$objet->id, ['raison' => 'Annonce non conforme'])
            ->assertSessionHas('succes');

        $this->assertSame('retiree', $objet->fresh()->statut);
        $this->assertSame('refusee', $demande->fresh()->statut);
    }
}
