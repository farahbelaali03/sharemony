<?php

namespace Tests\Feature;

use App\Mail\DecisionPremium;
use App\Models\Categorie;
use App\Models\DemandePremium;
use App\Models\Objet;
use App\Models\Premium;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PremiumTest extends TestCase
{
    use RefreshDatabase;

    private Utilisateur $partenaire;

    private Objet $objet;

    protected function setUp(): void
    {
        parent::setUp();

        $this->partenaire = Utilisateur::create([
            'email' => 'partenaire@test.ma', 'mot_de_passe' => 'motdepasse123',
            'role' => 'membre', 'surnom' => 'farah', 'ville' => 'Tétouan', 'actif' => true,
        ]);

        $this->objet = Objet::create([
            'id_partenaire' => $this->partenaire->id,
            'id_categorie' => Categorie::create(['nom' => 'Cordes'])->id,
            'titre' => 'Oud', 'description' => 'Oud oriental', 'etat' => 'bon',
            'prix_jour' => 40, 'ville' => 'Tétouan',
            'date_debut_dispo' => today(), 'date_fin_dispo' => today()->addMonth(),
        ]);
    }

    private function admin(): Utilisateur
    {
        return Utilisateur::factory()->admin()->create();
    }

    public function test_durees_7_15_30_seulement(): void
    {
        $this->actingAs($this->partenaire)
            ->post('/Objets/premium/'.$this->objet->id, ['duree' => 10])
            ->assertSessionHasErrors('duree');

        $this->actingAs($this->partenaire)
            ->post('/Objets/premium/'.$this->objet->id, ['duree' => 7])
            ->assertRedirect('/Objets/mesAnnonces');

        // la demande attend la décision de l'admin : pas encore de premium
        $this->assertDatabaseHas('demande_premium', ['id_objet' => $this->objet->id, 'duree_jours' => 7, 'statut' => 'en_attente']);
        $this->assertDatabaseCount('premium', 0);
    }

    public function test_l_admin_accepte_et_le_premium_demarre(): void
    {
        Mail::fake();
        $this->actingAs($this->partenaire)->post('/Objets/premium/'.$this->objet->id, ['duree' => 7]);
        $demande = DemandePremium::first();

        $this->actingAs($this->admin())->post('/Admin/premium/accepter/'.$demande->id)->assertSessionHas('succes');

        $premium = Premium::first();
        $this->assertSame(today()->toDateString(), $premium->date_debut->toDateString());
        $this->assertSame(today()->addDays(7)->toDateString(), $premium->date_fin->toDateString());
        $this->assertSame('acceptee', $demande->fresh()->statut);
        $this->assertDatabaseHas('notification', [
            'id_utilisateur' => $this->partenaire->id,
            'message' => 'Premium activé : « Oud » est en première page jusqu\'au '.today()->addDays(7)->format('d/m/Y').'.',
        ]);
        Mail::assertSent(DecisionPremium::class, fn ($mail) => $mail->hasTo('partenaire@test.ma'));
    }

    public function test_prolongation_d_une_option_en_cours(): void
    {
        Premium::create([
            'id_objet' => $this->objet->id, 'duree_jours' => 7,
            'date_debut' => today(), 'date_fin' => today()->addDays(7), 'actif' => true,
        ]);
        $this->actingAs($this->partenaire)->post('/Objets/premium/'.$this->objet->id, ['duree' => 15]);

        $this->actingAs($this->admin())->post('/Admin/premium/accepter/'.DemandePremium::first()->id);

        $this->assertSame(1, Premium::count());
        $this->assertSame(today()->addDays(22)->toDateString(), Premium::first()->date_fin->toDateString());
    }

    public function test_une_seule_demande_en_attente_par_annonce(): void
    {
        $this->actingAs($this->partenaire)->post('/Objets/premium/'.$this->objet->id, ['duree' => 7]);
        $this->actingAs($this->partenaire)->post('/Objets/premium/'.$this->objet->id, ['duree' => 15])
            ->assertSessionHas('erreur');

        $this->assertDatabaseCount('demande_premium', 1);
        $this->actingAs($this->partenaire)->get('/Objets/premium/'.$this->objet->id)
            ->assertSee('est en attente de validation');
        $this->actingAs($this->partenaire)->get('/Objets/mesAnnonces')->assertSee('Demande premium en attente');
    }

    public function test_l_admin_refuse_avec_une_raison(): void
    {
        Mail::fake();
        $this->actingAs($this->partenaire)->post('/Objets/premium/'.$this->objet->id, ['duree' => 30]);
        $demande = DemandePremium::first();
        $admin = $this->admin();

        $this->actingAs($admin)->post('/Admin/premium/refuser/'.$demande->id, ['raison' => ''])
            ->assertSessionHasErrors('raison');
        $this->actingAs($admin)->post('/Admin/premium/refuser/'.$demande->id, ['raison' => 'Annonce non conforme aux règles du site'])
            ->assertSessionHas('succes');

        $this->assertSame('refusee', $demande->fresh()->statut);
        $this->assertDatabaseCount('premium', 0);
        $this->assertDatabaseHas('notification', [
            'id_utilisateur' => $this->partenaire->id,
            'message' => 'Demande premium refusée : « Oud ». Raison : Annonce non conforme aux règles du site',
        ]);
        Mail::assertSent(DecisionPremium::class);

        // une demande déjà traitée ne s'accepte plus
        $this->actingAs($admin)->post('/Admin/premium/accepter/'.$demande->id)->assertSessionHas('erreur');
        $this->assertDatabaseCount('premium', 0);
    }

    public function test_pas_d_acceptation_si_l_annonce_n_est_plus_en_ligne(): void
    {
        $this->actingAs($this->partenaire)->post('/Objets/premium/'.$this->objet->id, ['duree' => 7]);
        $this->objet->statut = 'archivee';
        $this->objet->save();

        $this->actingAs($this->admin())->post('/Admin/premium/accepter/'.DemandePremium::first()->id)
            ->assertSessionHas('erreur');

        $this->assertDatabaseCount('premium', 0);
        $this->assertSame('en_attente', DemandePremium::first()->statut);
    }

    public function test_un_membre_ne_traite_pas_les_demandes(): void
    {
        $this->actingAs($this->partenaire)->post('/Objets/premium/'.$this->objet->id, ['duree' => 7]);

        $this->actingAs($this->partenaire)->get('/Admin/premium')->assertForbidden();
        $this->actingAs($this->partenaire)->post('/Admin/premium/accepter/'.DemandePremium::first()->id)->assertForbidden();
        $this->assertDatabaseCount('premium', 0);
    }

    public function test_l_admin_voit_les_demandes_en_attente(): void
    {
        $this->actingAs($this->partenaire)->post('/Objets/premium/'.$this->objet->id, ['duree' => 15]);

        $this->actingAs($this->admin())->get('/Admin/premium')
            ->assertOk()
            ->assertSee('Oud')
            ->assertSee('15 jours');
    }

    public function test_autre_partenaire_refuse(): void
    {
        $autre = Utilisateur::create([
            'email' => 'autre@test.ma', 'mot_de_passe' => 'motdepasse123',
            'role' => 'membre', 'surnom' => 'autre', 'ville' => 'Tanger', 'actif' => true,
        ]);

        $this->actingAs($autre)->get('/Objets/premium/'.$this->objet->id)->assertForbidden();
        $this->actingAs($autre)->post('/Objets/premium/'.$this->objet->id, ['duree' => 7])->assertForbidden();
    }

    public function test_page_premium_s_affiche(): void
    {
        $this->actingAs($this->partenaire)
            ->get('/Objets/premium/'.$this->objet->id)
            ->assertOk()
            ->assertSee('Votre oud en première page.');
    }

    // RG-12 : pas de premium sur une annonce archivée ou retirée
    public function test_premium_refuse_sur_annonce_archivee_ou_retiree(): void
    {
        foreach (['archivee', 'retiree'] as $statut) {
            $this->objet->statut = $statut;
            $this->objet->save();

            $this->actingAs($this->partenaire)->get('/Objets/premium/'.$this->objet->id)
                ->assertRedirect('/Objets/mesAnnonces');
            $this->actingAs($this->partenaire)->post('/Objets/premium/'.$this->objet->id, ['duree' => 7])
                ->assertRedirect('/Objets/mesAnnonces')
                ->assertSessionHas('erreur');
        }

        $this->assertDatabaseCount('premium', 0);
    }
}
