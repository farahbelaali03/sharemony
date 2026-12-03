<?php

namespace Tests\Feature;

use App\Models\Objet;
use App\Models\Reservation;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Vérifications de la version v0.1.2-alpha : parcours complets et règles de gestion
class AvantDemoTest extends TestCase
{
    use RefreshDatabase;

    // crée une réservation avec un statut donné (le statut n'est pas modifiable en masse)
    private function reservation(Objet $objet, Utilisateur $client, int $debut, int $fin, string $statut): Reservation
    {
        $reservation = new Reservation([
            'id_objet' => $objet->id,
            'id_client' => $client->id,
            'date_debut' => today()->addDays($debut),
            'date_fin' => today()->addDays($fin),
            'prix_total' => 50,
        ]);
        $reservation->statut = $statut;
        $reservation->save();

        return $reservation;
    }

    // --- Gabarit : aucun lien vers une page qui n'existe pas encore ---
    public function test_le_menu_ne_montre_pas_les_pages_de_la_beta(): void
    {
        $membre = Utilisateur::factory()->create();

        $this->actingAs($membre)->get('/')
            ->assertOk()
            ->assertDontSee('/Messages')
            ->assertDontSee('/Notifications')
            ->assertDontSee('/Utilisateurs/profil');

        $this->actingAs(Utilisateur::factory()->admin()->create())->get('/')
            ->assertOk()
            ->assertDontSee('/Admin')
            ->assertDontSee('Proposer un instrument');
    }

    public function test_la_fiche_ne_montre_pas_de_lien_vers_la_messagerie(): void
    {
        $objet = Objet::factory()->create();

        $this->get('/Annonces/'.$objet->id)
            ->assertOk()
            ->assertDontSee('/Messages')
            ->assertDontSee('/Partenaires');
    }

    // --- Recherche : seulement les annonces encore disponibles ---
    public function test_recherche_cache_annonce_expiree_et_compte_desactive(): void
    {
        $visible = Objet::factory()->create(['titre' => 'Violon visible']);
        Objet::factory()->create([
            'titre' => 'Violon expiré',
            'date_debut_dispo' => today()->subMonth()->toDateString(),
            'date_fin_dispo' => today()->subDay()->toDateString(),
        ]);
        $proprietaireBloque = Utilisateur::factory()->create(['actif' => false]);
        $objetBloque = Objet::factory()->create(['titre' => 'Violon bloqué', 'id_partenaire' => $proprietaireBloque->id]);

        $this->getJson('/Recherche/filtrer')
            ->assertOk()
            ->assertJsonCount(1, 'objets')
            ->assertJsonPath('objets.0.id', $visible->id);

        $this->get('/Annonces/'.$objetBloque->id)->assertNotFound();
    }

    // --- Réservation : la période de la recherche est reprise dans le formulaire ---
    public function test_formulaire_de_reservation_prerempli(): void
    {
        $objet = Objet::factory()->create();
        $debut = today()->addDays(3)->format('Y-m-d');
        $fin = today()->addDays(5)->format('Y-m-d');

        $this->actingAs(Utilisateur::factory()->create())
            ->get('/Reservations/reserver/'.$objet->id.'?debut='.$debut.'&fin='.$fin)
            ->assertOk()
            ->assertSee('value="'.$debut.'"', false)
            ->assertSee('value="'.$fin.'"', false);
    }

    // --- Demandes : une demande dont la date est passée ne peut plus être acceptée ---
    public function test_demande_passee_ne_peut_plus_etre_acceptee(): void
    {
        $objet = Objet::factory()->create(['date_debut_dispo' => today()->subMonth()->toDateString()]);
        $demande = $this->reservation($objet, Utilisateur::factory()->create(), -3, -1, 'en_attente');

        $this->actingAs($objet->partenaire)
            ->post('/Reservations/accepter/'.$demande->id)
            ->assertForbidden();

        $this->assertSame('en_attente', $demande->fresh()->statut);
    }

    // --- Archivage : demandes en attente refusées, location confirmée protégée ---
    public function test_archiver_refuse_les_demandes_en_attente(): void
    {
        $objet = Objet::factory()->create();
        $demande = $this->reservation($objet, Utilisateur::factory()->create(), 2, 3, 'en_attente');

        $this->actingAs($objet->partenaire)
            ->post('/Objets/archiver/'.$objet->id)
            ->assertRedirect('/Objets/mesAnnonces');

        $this->assertSame('archivee', $objet->fresh()->statut);
        $this->assertSame('refusee', $demande->fresh()->statut);
    }

    public function test_archiver_impossible_avec_une_location_confirmee(): void
    {
        $objet = Objet::factory()->create();
        $this->reservation($objet, Utilisateur::factory()->create(), 2, 3, 'confirmee');

        $this->actingAs($objet->partenaire)
            ->post('/Objets/archiver/'.$objet->id)
            ->assertSessionHas('erreur');

        $this->assertSame('active', $objet->fresh()->statut);
    }

    // --- Modification : la période doit contenir les réservations existantes ---
    public function test_modifier_ne_peut_pas_exclure_une_reservation(): void
    {
        $objet = Objet::factory()->create();
        $this->reservation($objet, Utilisateur::factory()->create(), 20, 22, 'confirmee');

        $this->actingAs($objet->partenaire)->post('/Objets/modifier/'.$objet->id, [
            'titre' => $objet->titre,
            'id_categorie' => $objet->id_categorie,
            'etat' => 'bon',
            'prix_jour' => 25,
            'caution' => 100,
            'description' => 'Très bon état.',
            'date_debut_dispo' => today()->format('Y-m-d'),
            'date_fin_dispo' => today()->addDays(10)->format('Y-m-d'),
            'ville' => 'Tétouan',
        ])->assertSessionHasErrors('date_fin_dispo');
    }

    // --- Inscription : téléphone obligatoire et au bon format ---
    public function test_inscription_refuse_un_telephone_invalide(): void
    {
        $this->post('/Utilisateurs/inscription', [
            'surnom' => 'nora', 'prenom' => 'Nora', 'nom' => 'Bennani',
            'email' => 'nora@test.ma', 'telephone' => 'abc', 'adresse' => '5, rue Tarik',
            'ville' => 'Tétouan', 'mot_de_passe' => 'motdepasse123', 'mot_de_passe_confirmation' => 'motdepasse123',
        ])->assertSessionHasErrors('telephone');

        $this->assertDatabaseMissing('utilisateur', ['email' => 'nora@test.ma']);
    }

    // --- Connexion : la limite compte par email, pas pour toute l'adresse IP ---
    public function test_limite_de_connexion_par_email(): void
    {
        $a = Utilisateur::factory()->create(['email' => 'a@test.ma']);
        $b = Utilisateur::factory()->create(['email' => 'b@test.ma']);

        for ($i = 0; $i < 6; $i++) {
            $this->post('/Utilisateurs/connexion', ['email' => 'a@test.ma', 'mot_de_passe' => 'faux']);
        }
        $this->post('/Utilisateurs/connexion', ['email' => 'a@test.ma', 'mot_de_passe' => 'faux'])
            ->assertSessionHasErrors(['email' => 'Trop de tentatives de connexion. Réessayez dans une minute.']);

        // un autre compte peut toujours se connecter depuis le même poste
        $this->post('/Utilisateurs/connexion', ['email' => 'b@test.ma', 'mot_de_passe' => 'password1234'])
            ->assertRedirect('/');
    }

    // --- Pages d'erreur en français ---
    public function test_pages_d_erreur_en_francais(): void
    {
        foreach ([419 => 'Le temps est écoulé.', 429 => 'Un peu de patience.', 500 => 'Petit couac.'] as $code => $texte) {
            $this->assertStringContainsString($texte, view('errors.'.$code)->render());
        }
    }
}
