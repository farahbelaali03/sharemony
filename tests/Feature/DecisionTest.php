<?php

namespace Tests\Feature;

use App\Mail\DecisionReservation;
use App\Mail\ReservationAnnulee;
use App\Models\Objet;
use App\Models\Reservation;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class DecisionTest extends TestCase
{
    use RefreshDatabase;

    private function demande(string $statut = 'en_attente'): Reservation
    {
        $objet = Objet::factory()->create();

        $reservation = new Reservation([
            'id_objet' => $objet->id,
            'id_client' => Utilisateur::factory()->create()->id,
            'date_debut' => now()->addDays(5)->toDateString(),
            'date_fin' => now()->addDays(7)->toDateString(),
            'prix_total' => 0,
        ]);
        $reservation->statut = $statut;
        $reservation->save();

        return $reservation;
    }

    public function test_acceptation_previent_le_client(): void
    {
        Mail::fake();
        $r = $this->demande();

        $this->actingAs($r->objet->partenaire)
            ->post("/Reservations/accepter/{$r->id}")
            ->assertRedirect();

        Mail::assertSent(DecisionReservation::class, fn ($m) => $m->hasTo($r->client->email) && $m->acceptee);
        $this->assertDatabaseHas('notification', ['id_utilisateur' => $r->id_client]);
    }

    public function test_refus_previent_le_client(): void
    {
        Mail::fake();
        $r = $this->demande();

        $this->actingAs($r->objet->partenaire)
            ->post("/Reservations/refuser/{$r->id}")
            ->assertRedirect();

        Mail::assertSent(DecisionReservation::class, fn ($m) => $m->hasTo($r->client->email) && ! $m->acceptee);
    }

    public function test_le_mail_d_acceptation_donne_le_telephone_du_proprietaire(): void
    {
        Mail::fake();
        $r = $this->demande();
        $r->objet->partenaire->update(['telephone' => '0600123456']);

        $this->actingAs($r->objet->partenaire)
            ->post("/Reservations/accepter/{$r->id}");

        Mail::assertSent(DecisionReservation::class, fn ($m) => str_contains($m->render(), '0600123456'));
    }

    public function test_un_refus_ne_donne_pas_le_telephone(): void
    {
        Mail::fake();
        $r = $this->demande();
        $r->objet->partenaire->update(['telephone' => '0600123456']);

        $this->actingAs($r->objet->partenaire)
            ->post("/Reservations/refuser/{$r->id}");

        Mail::assertSent(DecisionReservation::class, fn ($m) => ! str_contains($m->render(), '0600123456'));
    }

    public function test_annulation_previent_le_proprietaire(): void
    {
        Mail::fake();
        $r = $this->demande('confirmee');

        $this->actingAs($r->client)
            ->post("/Reservations/annuler/{$r->id}")
            ->assertRedirect(route('reservations.mes'));

        Mail::assertSent(ReservationAnnulee::class, fn ($m) => $m->hasTo($r->objet->partenaire->email));
    }

    public function test_un_autre_membre_ne_decide_pas_et_aucun_mail_part(): void
    {
        Mail::fake();
        $r = $this->demande();

        $this->actingAs(Utilisateur::factory()->create())
            ->post("/Reservations/accepter/{$r->id}")
            ->assertForbidden();

        Mail::assertNothingSent();
    }
}