<?php

namespace Tests\Feature;

use App\Mail\AnnonceIndisponible;
use App\Mail\AnnonceRetiree;
use App\Mail\DecisionAnnonce;
use App\Mail\EtatCompte;
use App\Models\Categorie;
use App\Models\Objet;
use App\Models\Premium;
use App\Models\Reservation;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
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

        $this->actingAs($this->admin())->post('/Admin/utilisateurs/activer/'.$membre->id, ['raison' => 'Annonces frauduleuses'])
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

    public function test_desactiver_un_compte_envoie_un_email_avec_la_raison(): void
    {
        Mail::fake();
        $membre = Utilisateur::factory()->create(['email' => 'membre@test.ma']);

        $this->actingAs($this->admin())->post('/Admin/utilisateurs/activer/'.$membre->id, ['raison' => 'Annonces frauduleuses'])
            ->assertSessionHas('succes');

        Mail::assertSent(EtatCompte::class, fn (EtatCompte $mail) => $mail->hasTo('membre@test.ma')
            && $mail->raison === 'Annonces frauduleuses');
    }

    public function test_desactiver_sans_raison_est_refuse(): void
    {
        Mail::fake();
        $membre = Utilisateur::factory()->create();

        $this->actingAs($this->admin())->post('/Admin/utilisateurs/activer/'.$membre->id, ['raison' => ''])
            ->assertSessionHasErrors('raison');
        $this->assertTrue($membre->fresh()->actif);
        Mail::assertNothingSent();
    }

    public function test_reactiver_un_compte_envoie_un_email(): void
    {
        Mail::fake();
        $membre = Utilisateur::factory()->create(['email' => 'membre@test.ma', 'actif' => false]);

        $this->actingAs($this->admin())->post('/Admin/utilisateurs/activer/'.$membre->id);

        $this->assertTrue($membre->fresh()->actif);
        Mail::assertSent(EtatCompte::class, fn (EtatCompte $mail) => $mail->hasTo('membre@test.ma'));
    }

    public function test_desactiver_marche_meme_si_l_email_ne_part_pas(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('serveur mail indisponible'));
        $membre = Utilisateur::factory()->create();

        $this->actingAs($this->admin())->post('/Admin/utilisateurs/activer/'.$membre->id, ['raison' => 'Test'])
            ->assertSessionHas('succes');
        $this->assertFalse($membre->fresh()->actif);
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

    public function test_valider_une_annonce_en_attente(): void
    {
        Mail::fake();
        $objet = Objet::factory()->create(['titre' => 'Violon Stentor', 'statut' => 'en_attente']);
        $admin = $this->admin();

        // pas visible pour les visiteurs, mais l'admin peut l'ouvrir pour la vérifier
        $this->get('/Annonces/'.$objet->id)->assertNotFound();
        $this->actingAs($admin)->get('/Annonces/'.$objet->id)->assertOk()->assertSee('Violon Stentor');
        $this->actingAs($admin)->get('/Admin')->assertSee('annonce à valider');
        $this->actingAs($admin)->get('/Admin/objets?statut=en_attente')->assertSee('Violon Stentor')->assertSee('Valider');

        $this->actingAs($admin)->post('/Admin/objets/valider/'.$objet->id)->assertSessionHas('succes');

        $this->assertSame('active', $objet->fresh()->statut);
        $this->assertDatabaseHas('notification', [
            'id_utilisateur' => $objet->id_partenaire,
            'message' => 'Annonce validée : « Violon Stentor » est maintenant en ligne.',
            'lien' => '/Annonces/'.$objet->id,
        ]);
        Mail::assertSent(DecisionAnnonce::class, fn ($mail) => $mail->hasTo($objet->partenaire->email));
    }

    public function test_refuser_une_annonce_avec_une_raison(): void
    {
        Mail::fake();
        $objet = Objet::factory()->create(['titre' => 'Violon Stentor', 'statut' => 'en_attente']);
        $admin = $this->admin();

        $this->actingAs($admin)->post('/Admin/objets/refuser/'.$objet->id, ['raison' => ''])
            ->assertSessionHasErrors('raison');
        $this->assertSame('en_attente', $objet->fresh()->statut);

        $this->actingAs($admin)->post('/Admin/objets/refuser/'.$objet->id, ['raison' => 'Photos floues'])
            ->assertSessionHas('succes');

        $this->assertSame('refusee', $objet->fresh()->statut);
        $this->assertDatabaseHas('notification', [
            'id_utilisateur' => $objet->id_partenaire,
            'message' => 'Annonce refusée : « Violon Stentor » n\'est pas validée. Raison : Photos floues',
            'lien' => '/Objets/modifier/'.$objet->id,
        ]);
        Mail::assertSent(DecisionAnnonce::class);
    }

    public function test_seule_une_annonce_en_attente_se_valide_ou_se_refuse(): void
    {
        $objet = Objet::factory()->create();
        $admin = $this->admin();

        $this->actingAs($admin)->post('/Admin/objets/valider/'.$objet->id)->assertSessionHas('erreur');
        $this->actingAs($admin)->post('/Admin/objets/refuser/'.$objet->id, ['raison' => 'Test'])->assertSessionHas('erreur');
        $this->assertSame('active', $objet->fresh()->statut);
    }

    public function test_un_membre_ne_valide_pas_une_annonce(): void
    {
        $objet = Objet::factory()->create(['statut' => 'en_attente']);

        $this->actingAs(Utilisateur::factory()->create())->post('/Admin/objets/valider/'.$objet->id)->assertForbidden();
        $this->assertSame('en_attente', $objet->fresh()->statut);
    }

    public function test_la_liste_des_annonces_est_paginee(): void
    {
        Objet::factory()->count(21)->create();

        $this->actingAs($this->admin())->get('/Admin/objets')
            ->assertOk()
            ->assertSee('Page 1 sur 2')
            ->assertSee('Suivant »', false);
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

    public function test_retirer_une_annonce_previent_le_proprietaire_et_les_clients(): void
    {
        Mail::fake();
        $objet = Objet::factory()->create(['titre' => 'Oud Mostafa']);
        $reservation = function (string $statut, int $debut, int $fin) use ($objet) {
            $r = Reservation::create([
                'id_objet' => $objet->id,
                'id_client' => Utilisateur::factory()->create()->id,
                'date_debut' => today()->addDays($debut),
                'date_fin' => today()->addDays($fin),
                'prix_total' => 90,
            ]);
            $r->statut = $statut;
            $r->save();

            return $r;
        };
        $demande = $reservation('en_attente', 5, 7);
        $aVenir = $reservation('confirmee', 1, 3);
        $enCours = $reservation('confirmee', -1, 2);

        $this->actingAs($this->admin())
            ->post('/Admin/objets/retirer/'.$objet->id, ['raison' => 'Annonce non conforme'])
            ->assertSessionHas('succes');

        // statuts : demande refusée, réservation à venir annulée, location en cours inchangée
        $this->assertSame('refusee', $demande->fresh()->statut);
        $this->assertSame('annulee', $aVenir->fresh()->statut);
        $this->assertSame('confirmee', $enCours->fresh()->statut);

        // le propriétaire : notification avec la raison + email
        $this->assertDatabaseHas('notification', ['id_utilisateur' => $objet->id_partenaire]);
        Mail::assertSent(AnnonceRetiree::class, fn ($mail) => $mail->hasTo($objet->partenaire->email) && $mail->nbAnnulees === 1);
        $this->assertDatabaseHas('notification', [
            'id_utilisateur' => $objet->id_partenaire,
            'message' => 'Annonce retirée : nous sommes désolés, « Oud Mostafa » a été retirée par l\'administration (1 réservation à venir annulée). Raison : Annonce non conforme',
        ]);
        Mail::assertSent(AnnonceRetiree::class, fn ($mail) => str_contains($mail->render(), 'Bonjour ')
            && str_contains($mail->render(), '1 réservation à venir a été annulée et le client a été prévenu.'));
        Mail::assertSent(AnnonceIndisponible::class, fn ($mail) => str_contains($mail->render(), 'Bonjour '.$aVenir->client->surnom));

        // les clients touchés : notification sans la raison, email seulement pour la réservation annulée
        $this->assertDatabaseHas('notification', ['id_utilisateur' => $demande->id_client]);
        $this->assertDatabaseHas('notification', ['id_utilisateur' => $aVenir->id_client]);
        $this->assertDatabaseMissing('notification', ['id_utilisateur' => $enCours->id_client]);
        $this->assertDatabaseMissing('notification', ['id_utilisateur' => $aVenir->id_client, 'message' => 'Annonce non conforme']);
        Mail::assertSent(AnnonceIndisponible::class, fn ($mail) => $mail->hasTo($aVenir->client->email));
        Mail::assertSent(AnnonceIndisponible::class, 1);
    }
}
