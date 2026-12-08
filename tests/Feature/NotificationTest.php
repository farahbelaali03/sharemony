<?php

namespace Tests\Feature;

use App\Mail\NouvelleDemande;
use App\Models\Notification;
use App\Models\Objet;
use App\Models\Utilisateur;
use App\Services\Agent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

// Centre de notifications (EF-21) et Agent::notifier().
class NotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    private function notification(Utilisateur $pour, string $message = 'Test : détail', ?string $lien = '/Recherche'): Notification
    {
        app(Agent::class)->notifier($pour, $message, $lien);

        return Notification::latest('id')->first();
    }

    public function test_une_demande_cree_une_notification_et_un_email_pour_le_proprietaire(): void
    {
        $objet = Objet::factory()->create();
        $client = Utilisateur::factory()->create();

        $this->actingAs($client)->post("/Reservations/reserver/{$objet->id}", [
            'debut' => now()->addDays(3)->toDateString(),
            'fin' => now()->addDays(4)->toDateString(),
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('notification', [
            'id_utilisateur' => $objet->id_partenaire,
            'lien' => '/Reservations/demandes',
            'lue' => false,
        ]);
        $this->assertDatabaseMissing('notification', ['id_utilisateur' => $client->id]);
        Mail::assertSent(NouvelleDemande::class);
    }

    public function test_notifier_sans_email_n_envoie_pas_d_email(): void
    {
        $membre = Utilisateur::factory()->create();

        $this->notification($membre);

        $this->assertDatabaseCount('notification', 1);
        Mail::assertNothingSent();
    }

    public function test_la_liste_montre_seulement_ses_notifications(): void
    {
        $moi = Utilisateur::factory()->create();
        $autre = Utilisateur::factory()->create();
        $this->notification($moi, 'Réservation acceptée : oud oriental');
        $this->notification($autre, 'Nouveau message : message secret');

        $this->actingAs($moi)->get('/Notifications')
            ->assertOk()
            ->assertSee('Réservation acceptée')
            ->assertSee('oud oriental')
            ->assertDontSee('message secret');
    }

    public function test_la_page_demande_d_etre_connecte(): void
    {
        $this->get('/Notifications')->assertRedirect('/Utilisateurs/connexion');
    }

    public function test_ouvrir_marque_comme_lue_et_redirige_vers_le_lien(): void
    {
        $moi = Utilisateur::factory()->create();
        $notification = $this->notification($moi, 'Avis : donnez votre avis', '/Reservations/mesReservations');

        $this->actingAs($moi)
            ->post("/Notifications/lire/{$notification->id}")
            ->assertRedirect('/Reservations/mesReservations');

        $this->assertTrue($notification->fresh()->lue);
    }

    public function test_la_notification_d_un_autre_renvoie_403(): void
    {
        $moi = Utilisateur::factory()->create();
        $autre = Utilisateur::factory()->create();
        $notification = $this->notification($autre);

        $this->actingAs($moi)->post("/Notifications/lire/{$notification->id}")->assertForbidden();

        $this->assertFalse($notification->fresh()->lue);
    }

    public function test_un_lien_externe_n_est_pas_suivi(): void
    {
        $moi = Utilisateur::factory()->create();
        $notification = $this->notification($moi, 'Test : piège', '//site-externe.example');

        $this->actingAs($moi)
            ->post("/Notifications/lire/{$notification->id}")
            ->assertRedirect('/Notifications');
    }

    public function test_filtre_non_lues_et_tout_marquer_comme_lu(): void
    {
        $moi = Utilisateur::factory()->create();
        $lue = $this->notification($moi, 'Ancienne : déjà vue');
        $lue->lue = true;
        $lue->save();
        $this->notification($moi, 'Nouvelle : pas encore vue');

        $this->actingAs($moi)->get('/Notifications?filtre=non-lues')
            ->assertSee('pas encore vue')
            ->assertDontSee('déjà vue')
            ->assertSee('Non lues (1)');

        $this->actingAs($moi)->from('/Notifications')->post('/Notifications/toutLire')->assertRedirect('/Notifications');

        $this->assertSame(0, $moi->notifications()->where('lue', false)->count());
    }

    // BA-04 : la cloche affiche le nombre de non lues ; une notification lue ne compte plus.
    public function test_la_cloche_du_menu_affiche_le_nombre_de_non_lues(): void
    {
        $moi = Utilisateur::factory()->create();

        $this->actingAs($moi)->get('/Recherche')
            ->assertSee('aria-label="Notifications"', false)
            ->assertDontSee('class="pastille"', false);

        $premiere = $this->notification($moi);
        $this->notification($moi);

        $this->actingAs($moi)->get('/Recherche')
            ->assertSee('Notifications, 2 non lues')
            ->assertSee('<span class="pastille" aria-hidden="true">2</span>', false);

        $this->actingAs($moi)->post('/Notifications/lire/'.$premiere->id);

        $this->actingAs($moi)->get('/Recherche')
            ->assertSee('Notifications, 1 non lue')
            ->assertSee('<span class="pastille" aria-hidden="true">1</span>', false);
    }

    public function test_la_route_non_lues_renvoie_le_nombre_en_json(): void
    {
        $moi = Utilisateur::factory()->create();
        $autre = Utilisateur::factory()->create();

        $premiere = $this->notification($moi);
        $derniere = $this->notification($moi);
        $this->notification($autre);
        $this->actingAs($moi)->post('/Notifications/lire/'.$premiere->id);

        $this->actingAs($moi)->getJson('/Notifications/nonLues')
            ->assertOk()
            ->assertExactJson(['nbNonLues' => 1, 'dernierId' => $derniere->id]);
    }

    public function test_la_route_non_lues_demande_d_etre_connecte(): void
    {
        $this->getJson('/Notifications/nonLues')->assertUnauthorized();
    }

    public function test_les_pages_chargent_le_script_de_rafraichissement(): void
    {
        // Visiteur non connecté : pas de script.
        $this->get('/Recherche')->assertOk()->assertDontSee('js/notifications.js');

        $moi = Utilisateur::factory()->create();
        $notification = $this->notification($moi);

        $this->actingAs($moi)->get('/Notifications')
            ->assertSee('js/notifications.js')
            ->assertSee('data-dernier-id="'.$notification->id.'"', false);
    }
}
