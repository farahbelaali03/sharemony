<?php

namespace Tests\Feature;

use App\Models\Avis;
use App\Models\Categorie;
use App\Models\Critere;
use App\Models\Objet;
use App\Models\Reservation;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

// Avis personnalisés : des critères propres à la famille de l'instrument (EF-22).
class AvisCriteresTest extends TestCase
{
    use RefreshDatabase;

    private Objet $objet;

    private Utilisateur $proprietaire;

    private Utilisateur $client;

    private Critere $etatCordes;

    private Critere $accordage;

    private Critere $embouchure;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();

        $this->objet = Objet::factory()->create(['titre' => 'Violon Stentor 4/4']);
        $this->proprietaire = $this->objet->partenaire;
        $this->client = Utilisateur::factory()->create(['surnom' => 'Chaimaa']);

        // deux critères pour la famille de l'objet, un pour une autre famille
        $this->etatCordes = Critere::create(['id_categorie' => $this->objet->id_categorie, 'nom' => 'État des cordes']);
        $this->accordage = Critere::create(['id_categorie' => $this->objet->id_categorie, 'nom' => 'Accordage']);
        $this->embouchure = Critere::create(['id_categorie' => Categorie::factory()->create()->id, 'nom' => 'Embouchure']);
    }

    private function reservation(?Objet $objet = null, int $finIlYa = 2): Reservation
    {
        $reservation = new Reservation([
            'id_objet' => ($objet ?? $this->objet)->id,
            'id_client' => $this->client->id,
            'date_debut' => today()->subDays($finIlYa + 2),
            'date_fin' => today()->subDays($finIlYa),
            'prix_total' => 75,
        ]);
        $reservation->statut = 'terminee';
        $reservation->save();

        return $reservation;
    }

    private function avisClient(Reservation $reservation, array $criteres)
    {
        return $this->actingAs($this->client)->post("/Avis/evaluer/{$reservation->id}", [
            'note_etat' => 5, 'note_sympathie' => 4, 'commentaire' => 'Super son.', 'criteres' => $criteres,
        ]);
    }

    public function test_le_formulaire_du_client_montre_les_criteres_de_la_famille_seulement(): void
    {
        $reservation = $this->reservation();

        $this->actingAs($this->client)->get("/Avis/evaluer/{$reservation->id}")
            ->assertOk()
            ->assertSee('État des cordes')
            ->assertSee('Accordage')
            ->assertDontSee('Embouchure');
    }

    public function test_le_proprietaire_ne_voit_aucun_critere(): void
    {
        $reservation = $this->reservation();

        $this->actingAs($this->proprietaire)->get("/Avis/evaluer/{$reservation->id}")
            ->assertOk()
            ->assertDontSee('Accordage');
    }

    public function test_les_notes_par_critere_sont_enregistrees_avec_l_avis(): void
    {
        $reservation = $this->reservation();

        $this->avisClient($reservation, [$this->etatCordes->id => 5, $this->accordage->id => 3])
            ->assertRedirect();

        $avis = Avis::where('id_reservation', $reservation->id)->firstOrFail();
        $this->assertDatabaseCount('note_critere', 2);
        $this->assertDatabaseHas('note_critere', ['id_avis' => $avis->id, 'id_critere' => $this->etatCordes->id, 'note' => 5]);
        $this->assertDatabaseHas('note_critere', ['id_avis' => $avis->id, 'id_critere' => $this->accordage->id, 'note' => 3]);
    }

    public function test_une_note_est_obligatoire_pour_chaque_critere(): void
    {
        $reservation = $this->reservation();

        $this->avisClient($reservation, [$this->etatCordes->id => 5])
            ->assertSessionHasErrors("criteres.{$this->accordage->id}");

        $this->assertDatabaseCount('avis', 0);
        $this->assertDatabaseCount('note_critere', 0);
    }

    public function test_une_note_de_critere_est_comprise_entre_un_et_cinq(): void
    {
        $reservation = $this->reservation();

        $this->avisClient($reservation, [$this->etatCordes->id => 6, $this->accordage->id => 0])
            ->assertSessionHasErrors(["criteres.{$this->etatCordes->id}", "criteres.{$this->accordage->id}"]);

        $this->assertDatabaseCount('avis', 0);
    }

    public function test_un_critere_d_une_autre_famille_est_ignore(): void
    {
        $reservation = $this->reservation();

        $this->avisClient($reservation, [
            $this->etatCordes->id => 5, $this->accordage->id => 4, $this->embouchure->id => 5,
        ])->assertRedirect();

        $this->assertDatabaseCount('note_critere', 2);
        $this->assertDatabaseMissing('note_critere', ['id_critere' => $this->embouchure->id]);
    }

    public function test_le_proprietaire_ne_peut_pas_envoyer_de_critere(): void
    {
        $reservation = $this->reservation();

        $this->actingAs($this->proprietaire)->post("/Avis/evaluer/{$reservation->id}", [
            'note_sympathie' => 5, 'criteres' => [$this->accordage->id => 5],
        ])->assertSessionHasErrors('criteres');

        $this->assertDatabaseCount('avis', 0);
    }

    public function test_une_famille_sans_critere_garde_le_formulaire_habituel(): void
    {
        $autre = Objet::factory()->create();
        $reservation = $this->reservation($autre);

        $this->actingAs($this->client)->post("/Avis/evaluer/{$reservation->id}", [
            'note_etat' => 4, 'note_sympathie' => 5,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('avis', 1);
        $this->assertDatabaseCount('note_critere', 0);
    }

    public function test_la_fiche_montre_la_moyenne_des_criteres_sur_les_avis_publies_seulement(): void
    {
        // avis publié : accordage 5 ; avis encore en attente : accordage 1 (ne compte pas, RG-09)
        foreach ([[true, 5, 2], [false, 1, 12]] as [$publie, $note, $finIlYa]) {
            $avis = Avis::create([
                'id_reservation' => $this->reservation(null, $finIlYa)->id,
                'id_auteur' => $this->client->id,
                'type' => 'client_vers_partenaire',
                'note_etat' => 5,
                'note_sympathie' => 5,
                'publie' => $publie,
            ]);
            $avis->notesCriteres()->create(['id_critere' => $this->accordage->id, 'note' => $note]);
        }

        $this->get("/Annonces/{$this->objet->id}")
            ->assertOk()
            ->assertSee('Accordage')
            ->assertSee('★ 5,0')
            ->assertDontSee('(2 avis)')
            ->assertDontSee('État des cordes');
    }
}
