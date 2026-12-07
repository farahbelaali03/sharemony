<?php

namespace Tests\Feature;

use App\Models\Avis;
use App\Models\Objet;
use App\Models\Premium;
use App\Models\Reservation;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

// Tâche quotidienne sharemony:quotidienne (EF-25).
class TacheQuotidienneTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function reservation(Objet $objet, string $statut, string $debut, string $fin): Reservation
    {
        $reservation = Reservation::create([
            'id_objet' => $objet->id,
            'id_client' => Utilisateur::factory()->create()->id,
            'date_debut' => $debut,
            'date_fin' => $fin,
            'prix_total' => 50,
        ]);
        $reservation->statut = $statut;
        $reservation->save();

        return $reservation;
    }

    public function test_location_echue_passe_a_terminee_avec_notifications(): void
    {
        Carbon::setTestNow('2026-12-10 01:00:00');
        $objet = Objet::factory()->create();
        $finie = $this->reservation($objet, 'confirmee', '2026-12-05', '2026-12-09');
        $enCours = $this->reservation($objet, 'confirmee', '2026-12-08', '2026-12-10');

        $this->artisan('sharemony:quotidienne')->assertSuccessful();

        $this->assertSame('terminee', $finie->fresh()->statut);
        $this->assertSame('confirmee', $enCours->fresh()->statut); // se termine aujourd'hui seulement
        $this->assertDatabaseHas('notification', [
            'id_utilisateur' => $finie->id_client,
            'lien' => '/Avis/evaluer/'.$finie->id,
        ]);
        $this->assertDatabaseHas('notification', [
            'id_utilisateur' => $objet->id_partenaire,
            'lien' => '/Avis/evaluer/'.$finie->id,
        ]);
    }

    public function test_demande_en_attente_depassee_passe_a_refusee(): void
    {
        Carbon::setTestNow('2026-12-10 01:00:00');
        $objet = Objet::factory()->create();
        $expiree = $this->reservation($objet, 'en_attente', '2026-12-09', '2026-12-12');
        $aujourdhui = $this->reservation($objet, 'en_attente', '2026-12-10', '2026-12-12');

        $this->artisan('sharemony:quotidienne')->assertSuccessful();

        $this->assertSame('refusee', $expiree->fresh()->statut);
        $this->assertSame('en_attente', $aujourdhui->fresh()->statut); // on peut encore accepter le jour même
        $this->assertDatabaseHas('notification', ['id_utilisateur' => $expiree->id_client]);
    }

    public function test_premium_fini_est_desactive(): void
    {
        Carbon::setTestNow('2026-12-10 01:00:00');
        $objet = Objet::factory()->create();
        $fini = Premium::create([
            'id_objet' => $objet->id, 'duree_jours' => 7,
            'date_debut' => '2026-12-02', 'date_fin' => '2026-12-09', 'actif' => true,
        ]);
        $enCours = Premium::create([
            'id_objet' => $objet->id, 'duree_jours' => 7,
            'date_debut' => '2026-12-05', 'date_fin' => '2026-12-12', 'actif' => true,
        ]);

        $this->artisan('sharemony:quotidienne')->assertSuccessful();

        $this->assertFalse($fini->fresh()->actif);
        $this->assertTrue($enCours->fresh()->actif);
        $this->assertDatabaseHas('notification', [
            'id_utilisateur' => $objet->id_partenaire,
            'lien' => '/Objets/premium/'.$objet->id,
        ]);
    }

    private function avisEnAttente(Reservation $reservation): Avis
    {
        return Avis::create([
            'id_reservation' => $reservation->id,
            'id_auteur' => $reservation->id_client,
            'type' => 'client_vers_partenaire',
            'note_etat' => 4,
            'note_sympathie' => 5,
            'commentaire' => 'Très bon état.',
            'publie' => false,
        ]);
    }

    public function test_avis_en_attente_publie_une_semaine_apres_la_fin(): void
    {
        Carbon::setTestNow('2026-12-10 01:00:00');
        $objet = Objet::factory()->create();
        // fin le 3 : délai jusqu'au 9 inclus, publié le 10
        $ancienne = $this->reservation($objet, 'terminee', '2026-12-01', '2026-12-03');
        // fin le 4 : on peut encore répondre aujourd'hui
        $recente = $this->reservation($objet, 'terminee', '2026-12-02', '2026-12-04');
        $avisAncien = $this->avisEnAttente($ancienne);
        $avisRecent = $this->avisEnAttente($recente);

        $this->artisan('sharemony:quotidienne')
            ->expectsOutput('Avis publiés : 1')
            ->assertSuccessful();

        $this->assertTrue($avisAncien->fresh()->publie);
        $this->assertFalse($avisRecent->fresh()->publie);
        $this->assertDatabaseHas('notification', [
            'id_utilisateur' => $ancienne->id_client,
            'lien' => '/Annonces/'.$objet->id,
        ]);
    }

    public function test_avis_deja_publie_n_est_pas_notifie_une_seconde_fois(): void
    {
        Carbon::setTestNow('2026-12-10 01:00:00');
        $objet = Objet::factory()->create();
        $reservation = $this->reservation($objet, 'terminee', '2026-12-01', '2026-12-03');
        $avis = $this->avisEnAttente($reservation);
        $avis->publie = true;
        $avis->save();

        $this->artisan('sharemony:quotidienne')
            ->expectsOutput('Avis publiés : 0')
            ->assertSuccessful();

        $this->assertDatabaseCount('notification', 0);
    }

    public function test_rien_a_faire_ne_cree_aucune_notification(): void
    {
        $this->artisan('sharemony:quotidienne')
            ->expectsOutput('Locations terminées : 0')
            ->assertSuccessful();

        $this->assertDatabaseCount('notification', 0);
    }

    public function test_la_tache_est_planifiee_chaque_nuit(): void
    {
        $this->artisan('schedule:list')
            ->expectsOutputToContain('sharemony:quotidienne')
            ->assertSuccessful();
    }
}
