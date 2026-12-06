<?php

namespace Tests\Feature;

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
        $this->assertDatabaseHas('notification', ['id_utilisateur' => $finie->id_client]);
        $this->assertDatabaseHas('notification', ['id_utilisateur' => $objet->id_partenaire]);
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
