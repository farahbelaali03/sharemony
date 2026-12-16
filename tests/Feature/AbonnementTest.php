<?php

namespace Tests\Feature;

use App\Mail\AlerteAnnonce;
use App\Models\Abonnement;
use App\Models\Categorie;
use App\Models\Notification;
use App\Models\Objet;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

// Abonnements aux alertes (EF-19) et notification des abonnés (EF-23, RG-15).
class AbonnementTest extends TestCase
{
    use RefreshDatabase;

    private Categorie $cordes;

    private Categorie $percussions;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Storage::fake('local');
        $this->cordes = Categorie::create(['nom' => 'Cordes']);
        $this->percussions = Categorie::create(['nom' => 'Percussions']);
    }

    private function abonner(Utilisateur $membre, ?Categorie $categorie, ?string $ville): Abonnement
    {
        return Abonnement::create([
            'id_utilisateur' => $membre->id,
            'id_categorie' => $categorie?->id,
            'ville' => $ville,
        ]);
    }

    private function annonce(Categorie $categorie, string $ville): array
    {
        return [
            'titre' => 'Violon Stentor 4/4',
            'id_categorie' => $categorie->id,
            'etat' => 'tres_bon',
            'prix_jour' => 45,
            'caution' => 300,
            'description' => 'Violon avec archet et étui.',
            'photos' => [UploadedFile::fake()->image('violon.jpg')],
            'date_debut_dispo' => today()->format('Y-m-d'),
            'date_fin_dispo' => today()->addMonth()->format('Y-m-d'),
            'ville' => $ville,
        ];
    }

    // publication par le membre puis validation par l'administrateur (les alertes partent à la validation)
    private function publierEtValider(Utilisateur $proprietaire, array $annonce): void
    {
        $this->actingAs($proprietaire)->post('/Objets/ajouter', $annonce)->assertRedirect('/Objets/mesAnnonces');

        $admin = Utilisateur::factory()->admin()->create();
        $this->actingAs($admin)->post('/Admin/objets/valider/'.Objet::latest('id')->first()->id);
    }

    // --- EF-19 : s'abonner et se désabonner ---

    public function test_la_page_des_alertes_s_affiche_pour_un_membre(): void
    {
        $membre = Utilisateur::factory()->create();
        $this->abonner($membre, $this->cordes, 'Tétouan');

        $this->actingAs($membre)->get('/Abonnements')
            ->assertOk()
            ->assertSee('Mes abonnements')
            ->assertSee('Nouvelle alerte')
            ->assertSee('Cordes');
    }

    public function test_un_visiteur_et_l_administrateur_n_ont_pas_acces_aux_alertes(): void
    {
        $this->get('/Abonnements')->assertRedirect('/Utilisateurs/connexion');

        $admin = Utilisateur::factory()->admin()->create();
        $this->actingAs($admin)->get('/Abonnements')->assertForbidden();
    }

    public function test_un_membre_s_abonne_a_une_famille_dans_une_ville(): void
    {
        $membre = Utilisateur::factory()->create();

        $this->actingAs($membre)->post('/Abonnements', ['id_categorie' => $this->cordes->id, 'ville' => '  tétouan '])
            ->assertRedirect('/Abonnements')
            ->assertSessionHas('succes');

        $this->assertDatabaseHas('abonnement', [
            'id_utilisateur' => $membre->id,
            'id_categorie' => $this->cordes->id,
            'ville' => 'Tétouan',
        ]);
    }

    public function test_un_membre_s_abonne_a_une_famille_seule_ou_a_une_ville_seule(): void
    {
        $membre = Utilisateur::factory()->create();

        $this->actingAs($membre)->post('/Abonnements', ['id_categorie' => $this->cordes->id, 'ville' => ''])
            ->assertSessionHasNoErrors();
        $this->actingAs($membre)->post('/Abonnements', ['id_categorie' => '', 'ville' => 'Martil'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('abonnement', ['id_utilisateur' => $membre->id, 'id_categorie' => $this->cordes->id, 'ville' => null]);
        $this->assertDatabaseHas('abonnement', ['id_utilisateur' => $membre->id, 'id_categorie' => null, 'ville' => 'Martil']);
    }

    public function test_une_alerte_sans_famille_ni_ville_est_refusee(): void
    {
        $membre = Utilisateur::factory()->create();

        $this->actingAs($membre)->post('/Abonnements', ['id_categorie' => '', 'ville' => '   '])
            ->assertSessionHasErrors(['id_categorie', 'ville']);

        $this->assertDatabaseCount('abonnement', 0);
    }

    public function test_une_alerte_en_double_est_refusee(): void
    {
        $membre = Utilisateur::factory()->create();
        $this->abonner($membre, $this->cordes, 'Tétouan');

        $this->actingAs($membre)->post('/Abonnements', ['id_categorie' => $this->cordes->id, 'ville' => 'TÉTOUAN'])
            ->assertSessionHasErrors('id_categorie');

        $this->assertDatabaseCount('abonnement', 1);
    }

    public function test_la_liste_des_villes_propose_les_villes_du_maroc_et_celles_des_annonces_sans_doublon(): void
    {
        $membre = Utilisateur::factory()->create();
        Objet::factory()->create(['ville' => 'Taza']);
        Objet::factory()->create(['ville' => 'Tetouan']); // sans accent : déjà dans la liste

        $page = $this->actingAs($membre)->get('/Abonnements')->assertOk()->getContent();

        $this->assertStringContainsString('<option value="Agadir">', $page);
        $this->assertStringContainsString('<option value="Dakhla">', $page);
        $this->assertStringContainsString('<option value="Taza">', $page);
        $this->assertSame(1, substr_count($page, '<option value="Tétouan"></option>')); // une fois dans les suggestions
        $this->assertStringNotContainsString('<option value="Tetouan"></option>', $page);
        // comme sur « Publier » : liste « Toutes les villes » … « Autre… », et le script qui affiche le champ de saisie
        $this->assertStringContainsString('Toutes les villes</option>', $page);
        $this->assertStringContainsString('value="__autre__"', $page);
        $this->assertStringContainsString('js/alertes.js', $page);
    }

    public function test_un_membre_peut_s_abonner_a_une_ville_qui_n_est_pas_dans_la_liste(): void
    {
        $membre = Utilisateur::factory()->create();

        $this->actingAs($membre)->post('/Abonnements', ['id_categorie' => $this->cordes->id, 'ville' => 'ifrane'])
            ->assertRedirect('/Abonnements');

        $this->assertDatabaseHas('abonnement', ['id_utilisateur' => $membre->id, 'ville' => 'Ifrane']);
    }

    public function test_un_membre_se_desabonne(): void
    {
        $membre = Utilisateur::factory()->create();
        $abonnement = $this->abonner($membre, $this->cordes, 'Tétouan');

        $this->actingAs($membre)->post("/Abonnements/supprimer/{$abonnement->id}")
            ->assertRedirect('/Abonnements');

        $this->assertDatabaseMissing('abonnement', ['id' => $abonnement->id]);
    }

    public function test_on_ne_peut_pas_supprimer_l_alerte_d_un_autre_membre(): void
    {
        $abonnement = $this->abonner(Utilisateur::factory()->create(), $this->cordes, 'Tétouan');
        $autre = Utilisateur::factory()->create();

        $this->actingAs($autre)->post("/Abonnements/supprimer/{$abonnement->id}")->assertForbidden();

        $this->assertDatabaseHas('abonnement', ['id' => $abonnement->id]);
    }

    // --- EF-23, RG-15 : notification des abonnés ---

    public function test_publier_une_annonce_previent_les_abonnes_de_la_famille_et_de_la_ville(): void
    {
        $proprietaire = Utilisateur::factory()->create();
        $familleEtVille = Utilisateur::factory()->create();
        $familleSeule = Utilisateur::factory()->create();
        $villeSeule = Utilisateur::factory()->create();
        $this->abonner($familleEtVille, $this->cordes, 'Tétouan');
        $this->abonner($familleSeule, $this->cordes, null);
        $this->abonner($villeSeule, null, 'tétouan');

        $this->publierEtValider($proprietaire, $this->annonce($this->cordes, 'Tétouan'));

        $objet = Objet::first();
        foreach ([$familleEtVille, $familleSeule, $villeSeule] as $abonne) {
            $this->assertDatabaseHas('notification', [
                'id_utilisateur' => $abonne->id,
                'message' => 'Nouvelle annonce : « Violon Stentor 4/4 » à Tétouan, 45 DH/jour',
                'lien' => '/Annonces/'.$objet->id,
            ]);
        }
        Mail::assertSent(AlerteAnnonce::class, 3);
    }

    public function test_une_ville_saisie_sans_accent_previent_quand_meme_l_abonne(): void
    {
        $proprietaire = Utilisateur::factory()->create();
        $abonne = Utilisateur::factory()->create();
        $this->abonner($abonne, $this->cordes, 'Tetouan');

        $this->publierEtValider($proprietaire, $this->annonce($this->cordes, 'Tétouan'));

        $this->assertDatabaseHas('notification', ['id_utilisateur' => $abonne->id]);
        Mail::assertSent(AlerteAnnonce::class, 1);
    }

    public function test_une_alerte_qui_ne_differe_que_par_les_accents_est_un_doublon(): void
    {
        $membre = Utilisateur::factory()->create();
        $this->abonner($membre, $this->cordes, 'Tétouan');

        $this->actingAs($membre)->post('/Abonnements', ['id_categorie' => $this->cordes->id, 'ville' => 'tetouan'])
            ->assertSessionHasErrors('id_categorie');

        $this->assertDatabaseCount('abonnement', 1);
    }

    public function test_les_abonnes_d_une_autre_famille_ou_d_une_autre_ville_ne_sont_pas_prevenus(): void
    {
        $proprietaire = Utilisateur::factory()->create();
        $autreFamille = Utilisateur::factory()->create();
        $autreVille = Utilisateur::factory()->create();
        $this->abonner($autreFamille, $this->percussions, 'Tétouan');
        $this->abonner($autreVille, $this->cordes, 'Martil');

        $this->publierEtValider($proprietaire, $this->annonce($this->cordes, 'Tétouan'));

        $this->assertDatabaseCount('notification', 1); // « Annonce validée » pour le propriétaire
        Mail::assertNotSent(AlerteAnnonce::class);
    }

    public function test_modifier_une_annonce_previent_les_abonnes(): void
    {
        $abonne = Utilisateur::factory()->create();
        $this->abonner($abonne, $this->cordes, 'Tétouan');
        $objet = Objet::factory()->create(['id_categorie' => $this->cordes->id, 'ville' => 'Tétouan']);
        $donnees = $this->annonce($this->cordes, 'Tétouan');
        unset($donnees['photos']);

        $this->actingAs($objet->partenaire)->post("/Objets/modifier/{$objet->id}", ['prix_jour' => 40] + $donnees)
            ->assertRedirect('/Objets/mesAnnonces');

        $this->assertDatabaseHas('notification', [
            'id_utilisateur' => $abonne->id,
            'message' => 'Annonce modifiée : « Violon Stentor 4/4 » à Tétouan, 40 DH/jour',
        ]);
        Mail::assertSent(AlerteAnnonce::class, fn (AlerteAnnonce $mail) => $mail->hasTo($abonne->email) && ! $mail->nouvelle);
    }

    public function test_enregistrer_une_annonce_sans_rien_changer_ne_previent_personne(): void
    {
        $abonne = Utilisateur::factory()->create();
        $this->abonner($abonne, $this->cordes, 'Tétouan');
        $objet = Objet::factory()->create(['id_categorie' => $this->cordes->id, 'ville' => 'Tétouan']);
        $donnees = $this->annonce($this->cordes, 'Tétouan');
        unset($donnees['photos']);

        // premier enregistrement : l'annonce change, l'abonné est prévenu
        $this->actingAs($objet->partenaire)->post("/Objets/modifier/{$objet->id}", $donnees)->assertRedirect('/Objets/mesAnnonces');
        $this->assertSame(1, $abonne->notifications()->count());

        // mêmes données renvoyées (clic sur Enregistrer sans rien toucher) : personne n'est prévenu
        $this->actingAs($objet->partenaire)->post("/Objets/modifier/{$objet->id}", $donnees)->assertRedirect('/Objets/mesAnnonces');
        $this->assertSame(1, $abonne->notifications()->count());
        Mail::assertSent(AlerteAnnonce::class, 1);
    }

    public function test_ajouter_une_photo_previent_les_abonnes_meme_si_les_champs_sont_identiques(): void
    {
        $abonne = Utilisateur::factory()->create();
        $this->abonner($abonne, $this->cordes, 'Tétouan');
        $objet = Objet::factory()->create(['id_categorie' => $this->cordes->id, 'ville' => 'Tétouan']);
        $donnees = $this->annonce($this->cordes, 'Tétouan');
        $sansPhoto = $donnees;
        unset($sansPhoto['photos']);

        $this->actingAs($objet->partenaire)->post("/Objets/modifier/{$objet->id}", $sansPhoto);
        $this->assertSame(1, $abonne->notifications()->count());

        // champs identiques mais une nouvelle photo : l'annonce a changé
        $this->actingAs($objet->partenaire)->post("/Objets/modifier/{$objet->id}", $donnees);
        $this->assertSame(2, $abonne->notifications()->count());
    }

    public function test_un_membre_avec_plusieurs_alertes_qui_correspondent_n_est_prevenu_qu_une_fois(): void
    {
        $proprietaire = Utilisateur::factory()->create();
        $abonne = Utilisateur::factory()->create();
        $this->abonner($abonne, $this->cordes, 'Tétouan');
        $this->abonner($abonne, $this->cordes, null);
        $this->abonner($abonne, null, 'Tétouan');

        $this->publierEtValider($proprietaire, $this->annonce($this->cordes, 'Tétouan'));

        $this->assertSame(1, Notification::where('id_utilisateur', $abonne->id)->count());
        Mail::assertSent(AlerteAnnonce::class, 1);
    }

    public function test_le_proprietaire_et_les_comptes_desactives_ne_sont_pas_prevenus(): void
    {
        $proprietaire = Utilisateur::factory()->create();
        $desactive = Utilisateur::factory()->create(['actif' => false]);
        $this->abonner($proprietaire, $this->cordes, 'Tétouan');
        $this->abonner($desactive, $this->cordes, 'Tétouan');

        $this->publierEtValider($proprietaire, $this->annonce($this->cordes, 'Tétouan'));

        $this->assertDatabaseCount('notification', 1); // « Annonce validée » pour le propriétaire
        Mail::assertNotSent(AlerteAnnonce::class);
    }

    public function test_une_annonce_en_attente_de_validation_ne_previent_personne(): void
    {
        $proprietaire = Utilisateur::factory()->create();
        $abonne = Utilisateur::factory()->create();
        $this->abonner($abonne, $this->cordes, 'Tétouan');

        $this->actingAs($proprietaire)->post('/Objets/ajouter', $this->annonce($this->cordes, 'Tétouan'));

        $this->assertSame('en_attente', Objet::first()->statut);
        $this->assertDatabaseCount('notification', 0);
        Mail::assertNothingSent();
    }

    public function test_modifier_une_annonce_archivee_ne_previent_personne(): void
    {
        $abonne = Utilisateur::factory()->create();
        $this->abonner($abonne, $this->cordes, 'Tétouan');
        $objet = Objet::factory()->create(['id_categorie' => $this->cordes->id, 'ville' => 'Tétouan', 'statut' => 'archivee']);
        $donnees = $this->annonce($this->cordes, 'Tétouan');
        unset($donnees['photos']);

        $this->actingAs($objet->partenaire)->post("/Objets/modifier/{$objet->id}", $donnees);

        $this->assertDatabaseCount('notification', 0);
        Mail::assertNothingSent();
    }

    public function test_supprimer_une_famille_supprime_les_alertes_de_cette_famille(): void
    {
        $abonnement = $this->abonner(Utilisateur::factory()->create(), $this->percussions, null);

        $this->percussions->delete();

        $this->assertDatabaseMissing('abonnement', ['id' => $abonnement->id]);
    }
}
