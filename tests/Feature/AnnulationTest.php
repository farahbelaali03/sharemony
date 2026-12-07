<?php

namespace Tests\Feature;

use App\Models\Objet;
use App\Models\Reservation;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnnulationTest extends TestCase
{
    use RefreshDatabase;

    private function reservation(string $debut, string $statut = 'en_attente'): Reservation
    {
        $client = Utilisateur::factory()->create();
        $objet = Objet::factory()->create();

        $reservation = new Reservation([
            'id_objet' => $objet->id,
            'id_client' => $client->id,
            'date_debut' => $debut,
            'date_fin' => now()->addDays(15)->toDateString(),
            'prix_total' => 0,
        ]);
        $reservation->statut = $statut;
        $reservation->save();

        return $reservation;
    }

    public function test_client_annule_avant_la_date_de_debut(): void
    {
        $r = $this->reservation(now()->addDays(5)->toDateString());

        $this->actingAs($r->client)
            ->post("/Reservations/annuler/{$r->id}")
            ->assertRedirect(route('reservations.mes'));

        $this->assertEquals('annulee', $r->fresh()->statut);
    }

    public function test_pas_d_annulation_le_jour_du_debut(): void
    {
        $r = $this->reservation(now()->toDateString());

        $this->actingAs($r->client)->post("/Reservations/annuler/{$r->id}")->assertForbidden();
        $this->assertEquals('en_attente', $r->fresh()->statut);
    }

    public function test_un_autre_membre_ne_peut_pas_annuler(): void
    {
        $r = $this->reservation(now()->addDays(5)->toDateString());

        $this->actingAs(Utilisateur::factory()->create())
            ->post("/Reservations/annuler/{$r->id}")
            ->assertForbidden();

        $this->assertEquals('en_attente', $r->fresh()->statut);
    }

    public function test_une_demande_refusee_ne_s_annule_pas(): void
    {
        $r = $this->reservation(now()->addDays(5)->toDateString(), 'refusee');

        $this->actingAs($r->client)->post("/Reservations/annuler/{$r->id}")->assertForbidden();
    }

    public function test_une_annulation_libere_les_dates(): void
    {
        $r = $this->reservation(now()->addDays(5)->toDateString(), 'confirmee');
        $this->actingAs($r->client)->post("/Reservations/annuler/{$r->id}");

        $this->assertFalse(Reservation::chevauche(
            $r->id_objet,
            now()->addDays(5),
            now()->addDays(15)
        ));
    }
}