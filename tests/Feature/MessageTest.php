<?php

namespace Tests\Feature;

use App\Mail\NouveauMessage;
use App\Models\Message;
use App\Models\Objet;
use App\Models\Utilisateur;
use App\Services\Agent;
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

    public function test_plusieurs_messages_d_affilee_ne_donnent_qu_une_notification_et_un_email(): void
    {
        $this->envoyer($this->membre, $this->proprietaire, 'Bonjour, le violon est-il libre ?');
        $this->envoyer($this->membre, $this->proprietaire, 'Je peux passer demain.');
        $this->envoyer($this->membre, $this->proprietaire, 'Répondez-moi quand vous pouvez.');

        // les 3 messages sont bien enregistrés, mais le destinataire n'est prévenu qu'une fois
        $this->assertSame(3, Message::count());
        $this->assertSame(1, $this->proprietaire->notifications()->where('lien', $this->url($this->membre))->count());
        Mail::assertSent(NouveauMessage::class, 1);
    }

    public function test_apres_lecture_de_la_conversation_le_message_suivant_previent_de_nouveau(): void
    {
        $this->envoyer($this->membre, $this->proprietaire, 'Premier message.');
        $this->actingAs($this->proprietaire)->get($this->url($this->membre))->assertOk(); // lu

        $this->envoyer($this->membre, $this->proprietaire, 'Deuxième message.');

        $this->assertSame(2, $this->proprietaire->notifications()->where('lien', $this->url($this->membre))->count());
        $this->assertSame(1, $this->proprietaire->notifications()->where('lue', false)->count());
        Mail::assertSent(NouveauMessage::class, 2);
    }

    public function test_ouvrir_la_conversation_marque_la_notification_comme_lue(): void
    {
        $this->envoyer($this->membre, $this->proprietaire);
        $this->assertSame(1, $this->proprietaire->notifications()->where('lue', false)->count());

        // Une autre notification non lue (autre sujet) ne doit pas changer.
        app(Agent::class)->notifier($this->proprietaire, 'Test : autre', '/Recherche');

        $this->actingAs($this->proprietaire)->get($this->url($this->membre))->assertOk();

        $this->assertSame(0, $this->proprietaire->notifications()
            ->where('lien', $this->url($this->membre))->where('lue', false)->count());
        $this->assertSame(1, $this->proprietaire->notifications()->where('lue', false)->count());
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

    public function test_une_conversation_avec_un_compte_desactive_n_est_plus_proposee(): void
    {
        $this->envoyer($this->membre, $this->proprietaire);
        $lien = $this->url($this->proprietaire);

        $this->actingAs($this->membre)->get('/Messages')->assertOk()->assertSee($lien);

        // Compte désactivé : la ligne disparaît de la liste (au lieu de mener à une 404).
        $this->proprietaire->update(['actif' => false]);
        $this->actingAs($this->membre)->get('/Messages')->assertOk()->assertDontSee($lien);

        // Compte réactivé : la conversation réapparaît.
        $this->proprietaire->update(['actif' => true]);
        $this->actingAs($this->membre)->get('/Messages')->assertOk()->assertSee($lien);
    }

    public function test_les_nouveaux_messages_arrivent_en_json_et_sont_lus(): void
    {
        $this->envoyer($this->membre, $this->proprietaire, 'Premier message');
        $premier = Message::first();

        // Le propriétaire a la conversation ouverte (dernier message affiché : le premier).
        $this->actingAs($this->proprietaire)->get($this->url($this->membre))
            ->assertSee('data-dernier-id="'.$premier->id.'"', false)
            ->assertSee($this->url($this->membre).'/nouveaux');

        $this->envoyer($this->membre, $this->proprietaire, 'Deuxième message');
        $deuxieme = Message::latest('id')->first();

        $this->actingAs($this->proprietaire)
            ->getJson($this->url($this->membre).'/nouveaux?apres='.$premier->id)
            ->assertOk()
            ->assertJsonCount(1, 'messages')
            ->assertJsonPath('messages.0.id', $deuxieme->id)
            ->assertJsonPath('messages.0.contenu', 'Deuxième message')
            ->assertJsonPath('messages.0.deMoi', false);

        // Lu à l'arrivée, et sa notification aussi.
        $this->assertTrue($deuxieme->fresh()->lu);
        $this->assertSame(0, $this->proprietaire->notifications()->where('lue', false)->count());
    }

    public function test_les_nouveaux_messages_restent_prives(): void
    {
        // Visiteur non connecté (avant tout actingAs).
        $this->getJson($this->url($this->membre).'/nouveaux')->assertUnauthorized();

        $this->envoyer($this->membre, $this->proprietaire);
        $intrus = Utilisateur::factory()->create();

        $this->actingAs($intrus)->getJson($this->url($this->membre).'/nouveaux')->assertForbidden();
    }

    public function test_les_nouveaux_messages_sont_envoyes_en_texte_brut(): void
    {
        $this->envoyer($this->membre, $this->proprietaire, '<script>alert(1)</script>');

        // Le JSON garde le texte tel quel ; messages.js l'affiche avec textContent (jamais en HTML).
        $this->actingAs($this->proprietaire)->getJson($this->url($this->membre).'/nouveaux?apres=0')
            ->assertJsonPath('messages.0.contenu', '<script>alert(1)</script>');
    }
}
