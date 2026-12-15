<?php

namespace Tests\Feature;

use App\Models\Objet;
use App\Models\Reservation;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EmailsRobustesTest extends TestCase
{
    use RefreshDatabase;

    private function panneSmtp(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP injoignable'));
    }

    public function test_connexion_avec_smtp_en_panne_affiche_un_message(): void
    {
        Utilisateur::factory()->create(['email' => 'a@test.ma', 'mot_de_passe' => 'password1234']);
        $this->panneSmtp();

        $this->post('/Utilisateurs/connexion', ['email' => 'a@test.ma', 'mot_de_passe' => 'password1234'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_mot_de_passe_oublie_avec_smtp_en_panne_garde_le_meme_message(): void
    {
        Utilisateur::factory()->create(['email' => 'a@test.ma']);
        $this->panneSmtp();

        $this->post('/Utilisateurs/motDePasseOublie', ['email' => 'a@test.ma'])
            ->assertSessionHas('succes');
    }

    public function test_reservation_acceptee_meme_si_l_email_echoue(): void
    {
        $objet = Objet::factory()->create();
        $client = Utilisateur::factory()->create();

        $reservation = new Reservation([
            'id_objet' => $objet->id,
            'id_client' => $client->id,
            'date_debut' => now()->addDays(5)->toDateString(),
            'date_fin' => now()->addDays(7)->toDateString(),
            'prix_total' => 0,
        ]);
        $reservation->statut = 'en_attente';
        $reservation->save();

        $this->panneSmtp();

        $this->actingAs($objet->partenaire)
            ->post("/Reservations/accepter/{$reservation->id}")
            ->assertRedirect();

        $this->assertDatabaseHas('reservation', ['id' => $reservation->id, 'statut' => 'confirmee']);
    }
}