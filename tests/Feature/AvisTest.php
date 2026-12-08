<?php

namespace Tests\Feature;

use App\Models\Avis;
use App\Models\Objet;
use App\Models\Reservation;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

// Évaluations croisées (EF-22, RG-08, RG-09, RG-10).
class AvisTest extends TestCase
{
    use RefreshDatabase;

    private Objet $objet;

    private Utilisateur $proprietaire;

    private Utilisateur $client;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();

        $this->objet = Objet::factory()->create(['titre' => 'Violon Stentor 4/4']);
        $this->proprietaire = $this->objet->partenaire;
        $this->client = Utilisateur::factory()->create(['surnom' => 'Chaimaa']);
    }

    private function reservation(string $statut = 'terminee', int $finIlYa = 2): Reservation
    {
        $reservation = new Reservation([
            'id_objet' => $this->objet->id,
            'id_client' => $this->client->id,
            'date_debut' => today()->subDays($finIlYa + 2),
            'date_fin' => today()->subDays($finIlYa),
            'prix_total' => 75,
        ]);
        $reservation->statut = $statut;
        $reservation->save();

        return $reservation;
    }

    private function avisClient(Reservation $reservation, array $donnees = [])
    {
        return $this->actingAs($this->client)->post("/Avis/evaluer/{$reservation->id}", $donnees + [
            'note_etat' => 5, 'note_sympathie' => 4, 'commentaire' => 'Super son.',
        ]);
    }

    private function avisProprietaire(Reservation $reservation)
    {
        return $this->actingAs($this->proprietaire)->post("/Avis/evaluer/{$reservation->id}", [
            'note_sympathie' => 5, 'commentaire' => 'Violon rendu à l’heure.',
        ]);
    }

    public function test_avis_impossible_avant_la_fin_de_la_location(): void
    {
        $reservation = $this->reservation('confirmee');

        $this->actingAs($this->client)->get("/Avis/evaluer/{$reservation->id}")->assertForbidden();
        $this->avisClient($reservation)->assertForbidden();
        $this->assertDatabaseCount('avis', 0);
    }

    public function test_formulaire_du_client_et_du_proprietaire(): void
    {
        $reservation = $this->reservation();

        $this->actingAs($this->client)->get("/Avis/evaluer/{$reservation->id}")
            ->assertOk()->assertSee('Comment s’est passée votre location ?')->assertSee('État de l’objet');

        $this->actingAs($this->proprietaire)->get("/Avis/evaluer/{$reservation->id}")
            ->assertOk()->assertSee('Sympathie du client')->assertDontSee('État de l’objet');
    }

    public function test_un_inconnu_recoit_403(): void
    {
        $reservation = $this->reservation();
        $inconnu = Utilisateur::factory()->create();

        $this->actingAs($inconnu)->get("/Avis/evaluer/{$reservation->id}")->assertForbidden();
        $this->actingAs($inconnu)->post("/Avis/evaluer/{$reservation->id}", ['note_sympathie' => 1])->assertForbidden();
    }

    public function test_type_deduit_et_pas_publie_tant_qu_un_seul_a_repondu(): void
    {
        $reservation = $this->reservation();

        $this->avisClient($reservation)->assertRedirect('/Reservations/mesReservations');

        $this->assertDatabaseHas('avis', [
            'id_reservation' => $reservation->id,
            'id_auteur' => $this->client->id,
            'type' => 'client_vers_partenaire',
            'note_etat' => 5,
            'publie' => false,
        ]);
        // le propriétaire est invité à répondre
        $this->assertDatabaseHas('notification', [
            'id_utilisateur' => $this->proprietaire->id,
            'lien' => '/Avis/evaluer/'.$reservation->id,
        ]);
        // RG-09 : rien n'est visible sur la fiche
        $this->get("/Annonces/{$this->objet->id}")->assertDontSee('Super son.');
    }

    public function test_un_seul_avis_par_personne(): void
    {
        $reservation = $this->reservation();

        $this->avisClient($reservation);
        $this->avisClient($reservation, ['commentaire' => 'Deuxième avis'])->assertForbidden();

        $this->assertDatabaseCount('avis', 1);
    }

    public function test_publies_quand_les_deux_ont_repondu_et_note_dans_la_recherche(): void
    {
        $reservation = $this->reservation();

        $this->avisClient($reservation);
        $this->avisProprietaire($reservation)->assertRedirect('/Reservations/demandes');

        $this->assertSame(2, Avis::where('id_reservation', $reservation->id)->where('publie', true)->count());
        $this->assertDatabaseHas('avis', [
            'id_auteur' => $this->proprietaire->id, 'type' => 'partenaire_vers_client', 'note_etat' => null,
        ]);
        // les deux personnes sont prévenues de la publication
        $this->assertSame(1, $this->client->notifications()->where('message', 'like', 'Avis publiés%')->count());
        $this->assertSame(1, $this->proprietaire->notifications()->where('message', 'like', 'Avis publiés%')->count());

        // RG-10 : notes calculées à partir des avis publiés, visibles sur la fiche
        $this->get("/Annonces/{$this->objet->id}")->assertSee('Super son.');
        $objet = Objet::query()->avecNotes()->findOrFail($this->objet->id);
        $this->assertEquals(5, $objet->note_objet);
        $this->assertEquals(4, $objet->note_partenaire);
    }

    public function test_le_proprietaire_ne_donne_pas_de_note_d_etat(): void
    {
        $reservation = $this->reservation();

        $this->actingAs($this->proprietaire)
            ->post("/Avis/evaluer/{$reservation->id}", ['note_sympathie' => 4, 'note_etat' => 1])
            ->assertSessionHasErrors('note_etat');
    }

    public function test_notes_obligatoires_et_bornees(): void
    {
        $reservation = $this->reservation();

        $this->avisClient($reservation, ['note_etat' => 6, 'note_sympathie' => ''])
            ->assertSessionHasErrors(['note_etat', 'note_sympathie']);

        $this->assertDatabaseCount('avis', 0);
    }

    public function test_plus_d_avis_une_semaine_apres_la_fin(): void
    {
        $reservation = $this->reservation('terminee', 7);

        $this->actingAs($this->client)->get("/Avis/evaluer/{$reservation->id}")->assertForbidden();
    }

    public function test_bouton_donner_mon_avis_dans_mes_reservations_et_demandes(): void
    {
        $reservation = $this->reservation();

        $this->actingAs($this->client)->get('/Reservations/mesReservations')->assertSee('Donner mon avis');
        $this->actingAs($this->proprietaire)->get('/Reservations/demandes')->assertSee('Donner mon avis');

        $this->avisClient($reservation);

        $this->actingAs($this->client)->get('/Reservations/mesReservations')
            ->assertDontSee('Donner mon avis')->assertSee('Avis envoyé');
    }
}
