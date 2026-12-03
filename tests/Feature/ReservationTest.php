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

    public function test_partenaire_ne_peut_pas_reserver(): void
    {
        $partenaire = Utilisateur::factory()->partenaire()->create();

        $this->actingAs($partenaire)
            ->post("/Reservations/reserver/{$this->objet->id}", [
                'debut' => $this->jour(10),
                'fin' => $this->jour(12),
            ])
            ->assertForbidden();
    }

    public function test_accepter_reserve_au_proprietaire(): void
    {
        $reservation = $this->reservationExistante($this->jour(10), $this->jour(12), 'en_attente');
        $autrePartenaire = Utilisateur::factory()->partenaire()->create();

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
}
