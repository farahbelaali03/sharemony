<?php

namespace Tests\Feature;

use App\Models\Avis;
use App\Models\Objet;
use App\Models\Reservation;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Profil public du propriétaire (EF-09).
class ProfilMembreTest extends TestCase
{
    use RefreshDatabase;

    // location terminée sur l'objet, avec un avis du client
    private function locationAvecAvis(Objet $objet, int $note, bool $publie, string $commentaire): void
    {
        $client = Utilisateur::factory()->create();
        $reservation = Reservation::create([
            'id_objet' => $objet->id,
            'id_client' => $client->id,
            'date_debut' => today()->subDays(10),
            'date_fin' => today()->subDays(8),
            'prix_total' => 75,
        ]);
        $reservation->statut = 'terminee';
        $reservation->save();

        Avis::create([
            'id_reservation' => $reservation->id,
            'id_auteur' => $client->id,
            'type' => 'client_vers_partenaire',
            'note_etat' => $note,
            'note_sympathie' => $note,
            'commentaire' => $commentaire,
            'publie' => $publie,
        ]);
    }

    public function test_un_visiteur_voit_le_profil_d_un_proprietaire(): void
    {
        $proprietaire = Utilisateur::factory()->create(['surnom' => 'rachid_music', 'ville' => 'Tétouan']);
        Objet::factory()->create(['id_partenaire' => $proprietaire->id, 'titre' => 'Oud libanais']);

        $this->get('/Membres/'.$proprietaire->id)
            ->assertOk()
            ->assertSee('rachid_music')
            ->assertSee('Tétouan')
            ->assertSee('Oud libanais');
    }

    public function test_le_profil_ne_montre_aucune_donnee_personnelle(): void
    {
        $proprietaire = Utilisateur::factory()->create([
            'email' => 'prive@test.ma', 'telephone' => '0611223344', 'adresse' => '12 rue cachée', 'nom' => 'Cachenom',
        ]);

        $this->get('/Membres/'.$proprietaire->id)
            ->assertOk()
            ->assertDontSee('prive@test.ma')
            ->assertDontSee('0611223344')
            ->assertDontSee('12 rue cachée')
            ->assertDontSee('Cachenom');
    }

    public function test_seuls_les_avis_publies_et_les_annonces_en_ligne_sont_montres(): void
    {
        $proprietaire = Utilisateur::factory()->create();
        $objet = Objet::factory()->create(['id_partenaire' => $proprietaire->id]);
        $archivee = Objet::factory()->create(['id_partenaire' => $proprietaire->id, 'titre' => 'Batterie archivée']);
        $archivee->statut = 'archivee';
        $archivee->save();

        $this->locationAvecAvis($objet, 4, true, 'Très sympathique');
        $this->locationAvecAvis($objet, 1, false, 'Avis pas encore publié');

        $this->get('/Membres/'.$proprietaire->id)
            ->assertOk()
            ->assertSee('Très sympathique')
            ->assertDontSee('Avis pas encore publié')
            ->assertDontSee('Batterie archivée')
            ->assertSeeInOrder(['<strong>2</strong>', 'locations terminées'], false)
            ->assertSee('(1 avis)', false);
    }

    public function test_compte_desactive_ou_admin_introuvable(): void
    {
        $inactif = Utilisateur::factory()->create(['actif' => false]);
        $admin = Utilisateur::factory()->admin()->create();

        $this->get('/Membres/'.$inactif->id)->assertNotFound();
        $this->get('/Membres/'.$admin->id)->assertNotFound();
        $this->get('/Membres/99999')->assertNotFound();
    }

    public function test_la_fiche_annonce_mene_au_profil(): void
    {
        $objet = Objet::factory()->create();

        $this->get('/Annonces/'.$objet->id)
            ->assertOk()
            ->assertSee('/Membres/'.$objet->id_partenaire, false)
            ->assertSee('Voir le profil');
    }
}
