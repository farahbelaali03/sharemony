<?php

namespace Tests\Feature;

use App\Mail\NouveauMessage;
use App\Models\Message;
use App\Models\Objet;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

// Messagerie au sujet d'une annonce (EF-20, RG-13).
class MessageTest extends TestCase
{
    use RefreshDatabase;

    private Objet $objet;

    private Utilisateur $proprietaire;

    private Utilisateur $membre;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();

        $this->objet = Objet::factory()->create(['titre' => 'Violon Stentor 4/4']);
        $this->proprietaire = $this->objet->partenaire;
        $this->membre = Utilisateur::factory()->create(['surnom' => 'Chaimaa']);
    }

    private function url(Utilisateur $avec): string
    {
        return "/Messages/{$this->objet->id}/{$avec->id}";
    }

    private function envoyer(Utilisateur $de, Utilisateur $a, string $contenu = 'Le violon est-il livré avec son étui ?')
    {
        return $this->actingAs($de)->post("/Messages/{$this->objet->id}/{$a->id}", ['contenu' => $contenu]);
    }

    public function test_un_membre_pose_une_question_au_proprietaire(): void
    {
        $this->envoyer($this->membre, $this->proprietaire)->assertRedirect($this->url($this->proprietaire));

        $this->assertDatabaseHas('message', [
            'id_objet' => $this->objet->id,
            'id_expediteur' => $this->membre->id,
            'id_destinataire' => $this->proprietaire->id,
            'lu' => false,
        ]);
        // notification et email au destinataire (tableau 13)
        $this->assertDatabaseHas('notification', [
            'id_utilisateur' => $this->proprietaire->id,
            'lien' => $this->url($this->membre),
        ]);
        Mail::assertSent(NouveauMessage::class, fn ($mail) => $mail->hasTo($this->proprietaire->email));
    }

    public function test_le_proprietaire_lit_et_repond(): void
    {
        $this->envoyer($this->membre, $this->proprietaire);

        $this->actingAs($this->proprietaire)->get('/Messages')
            ->assertOk()->assertSee('Chaimaa')->assertSee('Violon Stentor 4/4');

        $this->actingAs($this->proprietaire)->get($this->url($this->membre))
            ->assertOk()->assertSee('Le violon est-il livré avec son étui ?');
        $this->assertTrue(Message::first()->lu); // lu à l'ouverture

        $this->envoyer($this->proprietaire, $this->membre, 'Oui, l’étui rigide est inclus.')->assertRedirect();

        $this->actingAs($this->membre)->get($this->url($this->proprietaire))
            ->assertSee('Oui, l’étui rigide est inclus.')
            ->assertSee('Réserver cet instrument');
    }

    public function test_une_autre_personne_ne_voit_pas_la_conversation(): void
    {
        $this->envoyer($this->membre, $this->proprietaire);
        $intrus = Utilisateur::factory()->create();

        // intrus -> membre : aucun des deux n'est propriétaire de l'annonce
        $this->actingAs($intrus)->get($this->url($this->membre))->assertForbidden();
        $this->envoyer($intrus, $this->membre)->assertForbidden();
        $this->actingAs($intrus)->get('/Messages')->assertDontSee('Le violon est-il livré');
    }

    public function test_pas_de_message_a_soi_meme(): void
    {
        $this->envoyer($this->proprietaire, $this->proprietaire)->assertForbidden();
        $this->assertDatabaseCount('message', 0);
    }

    public function test_message_vide_refuse(): void
    {
        $this->envoyer($this->membre, $this->proprietaire, '')->assertSessionHasErrors('contenu');
        $this->assertDatabaseCount('message', 0);
    }

    public function test_pas_de_nouvelle_conversation_sur_une_annonce_archivee(): void
    {
        $this->objet->statut = 'archivee';
        $this->objet->save();

        $this->envoyer($this->membre, $this->proprietaire)->assertForbidden();
    }

    public function test_connexion_obligatoire_et_bouton_sur_la_fiche(): void
    {
        $this->get('/Messages')->assertRedirect('/Utilisateurs/connexion');

        $this->actingAs($this->membre)->get("/Annonces/{$this->objet->id}")
            ->assertSee('Poser une question')->assertSee($this->url($this->proprietaire));

        // pas de bouton sur sa propre annonce
        $this->actingAs($this->proprietaire)->get("/Annonces/{$this->objet->id}")->assertDontSee('Poser une question');
    }

    public function test_le_contenu_est_echappe(): void
    {
        $this->envoyer($this->membre, $this->proprietaire, '<script>alert(1)</script>');

        $this->actingAs($this->proprietaire)->get($this->url($this->membre))
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;', false);
    }
}
