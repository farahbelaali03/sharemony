<?php

namespace Tests\Feature;

use App\Mail\NouvelleDemande;
use App\Models\Objet;
use App\Models\Reservation;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ReservationTest extends TestCase
{
    use RefreshDatabase;

    private Objet $objet;

    private Utilisateur $client;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->objet = Objet::factory()->create(); // 25 €/jour, livraison 10 €
        $this->client = Utilisateur::factory()->create();
    }

    private function jour(int $n): string
    {
        return now()->addDays($n)->toDateString();
    }

    private function reservationExistante(string $debut, string $fin, string $statut): Reservation
    {
        $reservation = new Reservation([
            'id_objet' => $this->objet->id,
            'id_client' => $this->client->id,
            'date_debut' => $debut,
            'date_fin' => $fin,
            'prix_total' => 0,
        ]);
        $reservation->statut = $statut;
        $reservation->save();

        return $reservation;
    }

    public function test_chevauchement_refuse(): void
    {
        $this->reservationExistante($this->jour(10), $this->jour(12), 'confirmee');

        $this->actingAs($this->client)
            ->post("/Reservations/reserver/{$this->objet->id}", [
                'debut' => $this->jour(11),
                'fin' => $this->jour(13),
            ])
            ->assertSessionHasErrors('debut');

        $this->assertDatabaseCount('reservation', 1);
    }

    public function test_dates_contigues_acceptees(): void
    {
        $this->reservationExistante($this->jour(10), $this->jour(12), 'confirmee');

        $this->actingAs($this->client)
            ->post("/Reservations/reserver/{$this->objet->id}", [
                'debut' => $this->jour(13),
                'fin' => $this->jour(14),
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('reservation', 2);
    }

    public function test_prix_avec_livraison_et_notification(): void
    {
        $this->actingAs($this->client)
            ->post("/Reservations/reserver/{$this->objet->id}", [
                'debut' => $this->jour(10),
                'fin' => $this->jour(12),
                'livraison' => 1,
                'adresse_livraison' => 'Rue 1, Tétouan',
            ])
            ->assertRedirect(route('reservations.mes'));

        $this->assertDatabaseHas('reservation', [
            'prix_total' => '85.00',
            'statut' => 'en_attente',
        ]);
        Mail::assertSent(NouvelleDemande::class);
    }

    public function test_prix_sans_livraison(): void
    {
        $this->actingAs($this->client)
            ->post("/Reservations/reserver/{$this->objet->id}", [
                'debut' => $this->jour(10),
                'fin' => $this->jour(12),
            ]);

        $this->assertDatabaseHas('reservation', ['prix_total' => '75.00']);
    }

    // Un membre ne peut pas réserver sa propre annonce.
    public function test_pas_de_reservation_de_sa_propre_annonce(): void
    {
        $proprietaire = $this->objet->partenaire;

        $this->actingAs($proprietaire)
            ->get("/Reservations/reserver/{$this->objet->id}")
            ->assertForbidden();

        $this->actingAs($proprietaire)
            ->post("/Reservations/reserver/{$this->objet->id}", [
                'debut' => $this->jour(10),
                'fin' => $this->jour(12),
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('reservation', 0);
    }

    // Un membre qui publie des annonces peut aussi réserver celle d'un autre.
    public function test_un_proprietaire_peut_reserver_l_annonce_d_un_autre(): void
    {
        $autreObjet = Objet::factory()->create();

        $this->actingAs($autreObjet->partenaire)
            ->post("/Reservations/reserver/{$this->objet->id}", [
                'debut' => $this->jour(10),
                'fin' => $this->jour(12),
            ])
            ->assertRedirect('/Reservations/mesReservations');

        $this->assertDatabaseHas('reservation', ['id_client' => $autreObjet->id_partenaire]);
    }

    public function test_admin_ne_peut_pas_reserver(): void
    {
        $this->actingAs(Utilisateur::factory()->admin()->create())
            ->post("/Reservations/reserver/{$this->objet->id}", [
                'debut' => $this->jour(10),
                'fin' => $this->jour(12),
            ])
            ->assertForbidden();
    }

    public function test_accepter_reserve_au_proprietaire(): void
    {
        $reservation = $this->reservationExistante($this->jour(10), $this->jour(12), 'en_attente');
        $autrePartenaire = Utilisateur::factory()->create();

        $this->actingAs($autrePartenaire)
            ->post("/Reservations/accepter/{$reservation->id}")
            ->assertForbidden();

        $this->actingAs($this->objet->partenaire)
            ->post("/Reservations/accepter/{$reservation->id}")
            ->assertRedirect();

        $this->assertEquals('confirmee', $reservation->fresh()->statut);
    }

    public function test_refuser_demande_deja_confirmee_interdit(): void
    {
        $reservation = $this->reservationExistante($this->jour(10), $this->jour(12), 'confirmee');

        $this->actingAs($this->objet->partenaire)
            ->post("/Reservations/refuser/{$reservation->id}")
            ->assertForbidden();

        $this->assertEquals('confirmee', $reservation->fresh()->statut);
    }

    public function test_sans_livraison_adresse_vide_acceptee(): void
    {
        $this->actingAs($this->client)
            ->post("/Reservations/reserver/{$this->objet->id}", [
                'debut' => $this->jour(10),
                'fin' => $this->jour(12),
                'livraison' => 0,
                'adresse_livraison' => '',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('reservation', 1);
    }

    public function test_mes_reservations_affiche_la_derniere_faite_en_premier(): void
    {
        // la dernière demande faite commence avant l'ancienne
        $ancienne = $this->reservationExistante($this->jour(20), $this->jour(22), 'confirmee');
        $derniere = $this->reservationExistante($this->jour(5), $this->jour(6), 'en_attente');

        $reservations = $this->actingAs($this->client)
            ->get('/Reservations/mesReservations')
            ->viewData('reservations');

        $this->assertEquals([$derniere->id, $ancienne->id], $reservations->pluck('id')->all());
    }

    public function test_demandes_recues_en_attente_puis_les_plus_recentes(): void
    {
        $attente1 = $this->reservationExistante($this->jour(30), $this->jour(31), 'en_attente');
        $attente2 = $this->reservationExistante($this->jour(5), $this->jour(6), 'en_attente');
        $refusee1 = $this->reservationExistante($this->jour(20), $this->jour(22), 'refusee');
        $refusee2 = $this->reservationExistante($this->jour(10), $this->jour(12), 'refusee');

        $demandes = $this->actingAs($this->objet->partenaire)
            ->get('/Reservations/demandes')
            ->viewData('demandes');

        $this->assertEquals(
            [$attente2->id, $attente1->id, $refusee2->id, $refusee1->id],
            $demandes->pluck('id')->all()
        );
    }
}
