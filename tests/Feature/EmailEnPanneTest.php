<?php

namespace Tests\Feature;

use App\Mail\NouveauMessage;
use App\Models\Message;
use App\Models\Objet;
use App\Models\Utilisateur;
use App\Services\Agent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

// Panne d'email (SMTP injoignable, quota Gmail atteint) : l'action de l'utilisateur ne doit pas échouer
// et la notification dans l'application doit être enregistrée quand même.
class EmailEnPanneTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Mail::to() lève une erreur, comme un serveur SMTP qui refuse l'envoi
        Mail::shouldReceive('to')->andThrow(new RuntimeException('SMTP injoignable'));
    }

    public function test_la_notification_est_enregistree_meme_si_l_email_echoue(): void
    {
        $destinataire = Utilisateur::factory()->create();
        $expediteur = Utilisateur::factory()->create();
        $objet = Objet::factory()->create();
        $message = Message::create([
            'id_objet' => $objet->id,
            'id_expediteur' => $expediteur->id,
            'id_destinataire' => $destinataire->id,
            'contenu' => 'Bonjour',
        ]);

        app(Agent::class)->notifier($destinataire, 'Test : détail', '/Notifications', new NouveauMessage($message));

        $this->assertDatabaseHas('notification', ['id_utilisateur' => $destinataire->id, 'message' => 'Test : détail']);
    }

    public function test_envoyer_un_message_ne_plante_pas_quand_l_email_est_en_panne(): void
    {
        $objet = Objet::factory()->create();
        $proprietaire = $objet->partenaire;
        $membre = Utilisateur::factory()->create();

        $this->actingAs($membre)
            ->post("/Messages/{$objet->id}/{$proprietaire->id}", ['contenu' => 'Le violon est-il disponible ?'])
            ->assertRedirect("/Messages/{$objet->id}/{$proprietaire->id}");

        $this->assertDatabaseHas('message', ['id_expediteur' => $membre->id, 'id_destinataire' => $proprietaire->id]);
        $this->assertDatabaseHas('notification', ['id_utilisateur' => $proprietaire->id]);
    }
}
