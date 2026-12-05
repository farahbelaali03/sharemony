<?php

namespace Tests\Feature;

use App\Models\Objet;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FicheTest extends TestCase
{
    use RefreshDatabase;

    // EF-16 : la consultation d'une annonce est libre (RG-01).
    public function test_un_visiteur_consulte_une_annonce_active(): void
    {
        $objet = Objet::factory()->create(['titre' => 'Objet de test']);

        $this->get('/Annonces/'.$objet->id)
            ->assertOk()
            ->assertSee('Objet de test')
            ->assertSee('Réserver');
    }

    // RG-11 : une annonce archivée n'est plus consultable.
    public function test_annonce_archivee_introuvable(): void
    {
        $objet = Objet::factory()->create();
        DB::table('objet')->where('id', $objet->id)->update(['statut' => 'archivee']);

        $this->get('/Annonces/'.$objet->id)->assertNotFound();
    }

    // Sur sa propre annonce, on voit « Modifier mon annonce » à la place de « Réserver ».
    public function test_le_proprietaire_ne_voit_pas_reserver_sur_son_annonce(): void
    {
        $objet = Objet::factory()->create();

        $this->actingAs($objet->partenaire)->get('/Annonces/'.$objet->id)
            ->assertOk()
            ->assertDontSee('>Réserver<', false)
            ->assertSee('Modifier mon annonce');
    }

    // Un membre qui a ses propres annonces peut réserver celle d'un autre.
    public function test_un_membre_voit_reserver_sur_l_annonce_d_un_autre(): void
    {
        $objet = Objet::factory()->create();
        $autreProprietaire = Objet::factory()->create()->partenaire;

        $this->actingAs($autreProprietaire)->get('/Annonces/'.$objet->id)
            ->assertOk()
            ->assertSee('>Réserver<', false)
            ->assertDontSee('Modifier mon annonce');
    }

    public function test_fiche_client_reservee_aux_membres_connectes(): void
    {
        $client = Utilisateur::factory()->create();

        $this->get('/Clients/'.$client->id)->assertRedirect(); // visiteur : vers la connexion
        $this->actingAs(Utilisateur::factory()->admin()->create())->get('/Clients/'.$client->id)->assertForbidden();
    }

    // RG-06 : la fiche client n'expose ni le nom, ni le téléphone, ni l'adresse, ni l'email.
    public function test_fiche_client_sans_donnees_personnelles(): void
    {
        $client = Utilisateur::factory()->create([
            'surnom' => 'ClientTest',
            'nom' => 'Nom Secret',
            'telephone' => '0600000000',
            'adresse' => 'Adresse secrète',
        ]);
        $partenaire = Utilisateur::factory()->create();
        $objet = Objet::factory()->create(['id_partenaire' => $partenaire->id]);
        DB::table('reservation')->insert([
            'id_objet' => $objet->id,
            'id_client' => $client->id,
            'date_debut' => now()->addDays(5)->toDateString(),
            'date_fin' => now()->addDays(6)->toDateString(),
            'prix_total' => 50,
        ]);

        $this->actingAs($partenaire)->get('/Clients/'.$client->id)
            ->assertOk()
            ->assertSee('ClientTest')
            ->assertDontSee('Nom Secret')
            ->assertDontSee('0600000000')
            ->assertDontSee('Adresse secrète')
            ->assertDontSee($client->email);
    }

    public function test_fiche_client_compte_les_objets_loues(): void
    {
        $client = Utilisateur::factory()->create();
        $objet = Objet::factory()->create();
        foreach (['terminee', 'terminee', 'confirmee'] as $i => $statut) {
            DB::table('reservation')->insert([
                'id_objet' => $objet->id,
                'id_client' => $client->id,
                'date_debut' => now()->subDays(30 - $i * 5)->toDateString(),
                'date_fin' => now()->subDays(28 - $i * 5)->toDateString(),
                'prix_total' => 50,
                'statut' => $statut,
            ]);
        }

        $this->actingAs($objet->partenaire)
            ->get('/Clients/'.$client->id)
            ->assertOk()
            ->assertSee('2')
            ->assertSee('objets loués');
    }

    // RG-06 : un membre qui n'a reçu aucune demande de ce client ne voit pas sa fiche.
    public function test_fiche_client_refusee_sans_demande_recue(): void
    {
        $client = Utilisateur::factory()->create();

        $this->actingAs(Utilisateur::factory()->create())
            ->get('/Clients/'.$client->id)
            ->assertForbidden();
    }
}
