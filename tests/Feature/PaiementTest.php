<?php

namespace Tests\Feature;

use App\Mail\InfoPaiement;
use App\Models\Objet;
use App\Models\Paiement;
use App\Models\Premium;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\Stripe;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Mockery\MockInterface;
use RuntimeException;
use Stripe\Checkout\Session;
use Tests\TestCase;

// Stripe est remplacé par un faux : les tests ne vont jamais sur internet
class PaiementTest extends TestCase
{
    use RefreshDatabase;

    private Objet $objet;

    private Utilisateur $client;

    private MockInterface $stripe;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->objet = Objet::factory()->create();
        $this->client = Utilisateur::factory()->create();

        $this->stripe = $this->mock(Stripe::class);
        $this->stripe->shouldReceive('creerSession')->andReturnUsing(
            fn (Paiement $p) => Session::constructFrom(['id' => 'cs_test_'.$p->id, 'url' => 'https://checkout.stripe.com/c/'.$p->id])
        )->byDefault();
    }

    private function sessionStripe(Paiement $paiement, string $etat = 'paid'): Session
    {
        return Session::constructFrom([
            'id' => $paiement->session_stripe, 'payment_status' => $etat, 'payment_intent' => 'pi_'.$paiement->id,
        ]);
    }

    private function reservation(string $statut = 'confirmee'): Reservation
    {
        $reservation = new Reservation([
            'id_objet' => $this->objet->id, 'id_client' => $this->client->id,
            'date_debut' => today()->addDays(3), 'date_fin' => today()->addDays(5), 'prix_total' => 75,
        ]);
        $reservation->statut = $statut;
        $reservation->save();

        return $reservation;
    }

    private function payerPremium(int $duree = 15): Paiement
    {
        $this->actingAs($this->objet->partenaire)->post('/Objets/premium/'.$this->objet->id, ['duree' => $duree]);

        return Paiement::latest('id')->first();
    }

    private function payerReservation(Reservation $reservation): Paiement
    {
        $this->actingAs($this->client)->post('/Reservations/payer/'.$reservation->id);

        return Paiement::latest('id')->first();
    }

    // le membre revient de la page Stripe
    private function revenir(Paiement $paiement, string $etat = 'paid')
    {
        $this->stripe->shouldReceive('lireSession')->with($paiement->session_stripe)->andReturn($this->sessionStripe($paiement, $etat));

        return $this->actingAs($paiement->utilisateur)->get('/Paiements/retour?session_id='.$paiement->session_stripe);
    }

    public function test_le_premium_ouvre_la_page_stripe_au_bon_prix(): void
    {
        $this->actingAs($this->objet->partenaire)
            ->post('/Objets/premium/'.$this->objet->id, ['duree' => 15, 'montant' => 1])
            ->assertRedirect('https://checkout.stripe.com/c/'.Paiement::first()->id);

        $this->assertDatabaseHas('paiement', ['type' => 'premium', 'duree_jours' => 15, 'montant' => 49, 'statut' => 'en_attente']);
        $this->assertDatabaseCount('premium', 0); // rien n'est activé avant le paiement
    }

    public function test_le_premium_demarre_apres_le_paiement(): void
    {
        $paiement = $this->payerPremium(15);

        $this->revenir($paiement)->assertRedirect('/Objets/mesAnnonces')->assertSessionHas('succes');

        $this->assertSame('paye', $paiement->fresh()->statut);
        $this->assertSame(today()->addDays(15)->toDateString(), Premium::first()->date_fin->toDateString());
        Mail::assertSent(InfoPaiement::class, 1);
    }

    public function test_le_premium_paye_prolonge_celui_en_cours(): void
    {
        Premium::activer($this->objet, 7);

        $this->revenir($this->payerPremium(15));

        $this->assertDatabaseCount('premium', 1);
        $this->assertSame(today()->addDays(22)->toDateString(), Premium::first()->date_fin->toDateString());
    }

    public function test_retour_et_webhook_n_activent_qu_une_fois(): void
    {
        $paiement = $this->payerPremium(7);
        $this->stripe->shouldReceive('lireEvenement')->andReturn(\Stripe\Event::constructFrom([
            'type' => 'checkout.session.completed', 'data' => ['object' => $this->sessionStripe($paiement)->toArray() + ['object' => 'checkout.session']],
        ]));

        $this->post('/Stripe/webhook')->assertNoContent();
        $this->post('/Stripe/webhook')->assertNoContent();
        $this->revenir($paiement)->assertSessionHas('succes');

        $this->assertSame(today()->addDays(7)->toDateString(), Premium::first()->date_fin->toDateString());
        Mail::assertSent(InfoPaiement::class, 1);
    }

    public function test_paiement_non_termine_ou_abandonne(): void
    {
        $paiement = $this->payerPremium();

        $this->revenir($paiement, 'unpaid')->assertSessionHas('erreur');
        $this->actingAs($paiement->utilisateur)->get('/Paiements/annule/'.$paiement->id)
            ->assertRedirect('/Objets/mesAnnonces')->assertSessionHas('erreur');
        $this->actingAs($this->client)->get('/Paiements/annule/'.$paiement->id)->assertForbidden();

        $this->assertSame('en_attente', $paiement->fresh()->statut);
        $this->assertDatabaseCount('premium', 0);
    }

    public function test_un_autre_membre_ne_valide_pas_le_retour(): void
    {
        $paiement = $this->payerPremium();

        $this->actingAs($this->client)->get('/Paiements/retour?session_id='.$paiement->session_stripe)->assertNotFound();
        $this->actingAs($this->client)->get('/Paiements/retour')->assertNotFound();
    }

    public function test_stripe_indisponible_ne_fait_pas_planter_la_page(): void
    {
        $this->stripe->shouldReceive('creerSession')->andThrow(new RuntimeException('panne'));

        $this->actingAs($this->objet->partenaire)
            ->post('/Objets/premium/'.$this->objet->id, ['duree' => 7])->assertSessionHas('erreur');

        $this->assertDatabaseCount('paiement', 0);
    }

    public function test_premium_rembourse_si_l_annonce_est_retiree_entre_temps(): void
    {
        $paiement = $this->payerPremium();
        $this->objet->statut = 'retiree';
        $this->objet->save();
        $this->stripe->shouldReceive('rembourser')->once();

        $this->revenir($paiement)->assertSessionHas('erreur');

        $this->assertSame('rembourse', $paiement->fresh()->statut);
        $this->assertDatabaseCount('premium', 0);
    }

    public function test_le_client_paie_une_location_acceptee(): void
    {
        $reservation = $this->reservation();
        $this->actingAs($this->client)->get('/Reservations/mesReservations')->assertSee('Payer 75 DH en ligne');

        $paiement = $this->payerReservation($reservation);
        $this->assertEquals(75, $paiement->montant);
        $this->revenir($paiement)->assertRedirect('/Reservations/mesReservations')->assertSessionHas('succes');

        $this->actingAs($this->client)->get('/Reservations/mesReservations')
            ->assertSee('Payée en ligne')->assertDontSee('Payer 75 DH en ligne');
        $this->actingAs($this->objet->partenaire)->get('/Reservations/demandes')->assertSee('Payée en ligne');
        $this->assertDatabaseHas('notification', ['id_utilisateur' => $this->objet->id_partenaire, 'lien' => '/Reservations/demandes']);
        Mail::assertSent(InfoPaiement::class, 2);

        // déjà payée : pas de deuxième paiement
        $this->actingAs($this->client)->post('/Reservations/payer/'.$reservation->id)->assertForbidden();
    }

    public function test_seul_le_client_paie_et_seulement_apres_l_accord(): void
    {
        $enAttente = $this->reservation('en_attente');
        $this->actingAs($this->client)->post('/Reservations/payer/'.$enAttente->id)->assertForbidden();

        $confirmee = $this->reservation();
        $this->actingAs($this->objet->partenaire)->post('/Reservations/payer/'.$confirmee->id)->assertForbidden();

        $this->assertDatabaseCount('paiement', 0);
    }

    public function test_deux_pages_ouvertes_le_deuxieme_paiement_est_rembourse(): void
    {
        $reservation = $this->reservation();
        $premier = $this->payerReservation($reservation);
        $second = $this->payerReservation($reservation);
        $this->stripe->shouldReceive('rembourser')->once();

        $this->revenir($premier)->assertSessionHas('succes');
        $this->revenir($second)->assertSessionHas('erreur');

        $this->assertSame('paye', $premier->fresh()->statut);
        $this->assertSame('rembourse', $second->fresh()->statut);
    }

    public function test_annuler_une_location_payee_rembourse_le_client(): void
    {
        $reservation = $this->reservation();
        $paiement = $this->payerReservation($reservation);
        $this->revenir($paiement);
        $this->stripe->shouldReceive('rembourser')->once();

        $this->actingAs($this->client)->post('/Reservations/annuler/'.$reservation->id)->assertSessionHas('succes');

        $this->assertSame('rembourse', $paiement->fresh()->statut);
    }

    public function test_retrait_par_l_admin_rembourse_et_l_admin_peut_reessayer(): void
    {
        $paiement = $this->payerReservation($this->reservation());
        $this->revenir($paiement);
        $admin = Utilisateur::factory()->admin()->create();
        $this->stripe->shouldReceive('rembourser')->once()->andThrow(new RuntimeException('panne'));

        $this->actingAs($admin)->post('/Admin/objets/retirer/'.$this->objet->id, ['raison' => 'Test']);
        $this->assertSame('a_rembourser', $paiement->fresh()->statut);

        $this->stripe->shouldReceive('rembourser')->once();
        $this->actingAs($admin)->get('/Admin/paiements')->assertOk()->assertSee('À rembourser');
        $this->actingAs($admin)->post('/Admin/paiements/rembourser/'.$paiement->id)->assertSessionHas('succes');
        $this->assertSame('rembourse', $paiement->fresh()->statut);

        // une seule fois
        $this->actingAs($admin)->post('/Admin/paiements/rembourser/'.$paiement->id)->assertSessionHas('erreur');
    }

    public function test_un_membre_ne_voit_pas_les_paiements_de_l_admin(): void
    {
        $this->actingAs($this->client)->get('/Admin/paiements')->assertForbidden();
    }

    // ici le vrai service Stripe, sans appel internet : seule la signature est vérifiée
    public function test_webhook_verifie_la_signature(): void
    {
        $this->app->bind(Stripe::class, fn () => new Stripe);
        config(['services.stripe.webhook_secret' => 'whsec_test']);
        $contenu = json_encode(['id' => 'evt_1', 'object' => 'event', 'type' => 'autre', 'data' => ['object' => []]]);
        $heure = time();
        $envoyer = fn (string $signature) => $this->call('POST', '/Stripe/webhook', [], [], [],
            ['HTTP_STRIPE_SIGNATURE' => "t={$heure},v1={$signature}"], $contenu);

        $envoyer('fausse')->assertStatus(400);
        $envoyer(hash_hmac('sha256', $heure.'.'.$contenu, 'whsec_test'))->assertNoContent();
    }

    public function test_une_cle_reelle_est_refusee(): void
    {
        config(['services.stripe.secret' => 'sk_live_abc']);

        $this->expectException(RuntimeException::class);
        (new Stripe)->lireSession('cs_1');
    }
}
