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

    // Un partenaire ne peut pas réserver : le bouton « Réserver » est masqué.
    public function test_le_partenaire_ne_voit_pas_le_bouton_reserver(): void
    {
        $objet = Objet::factory()->create();
        $partenaire = Utilisateur::factory()->partenaire()->create();

        $this->actingAs($partenaire)->get('/Annonces/'.$objet->id)
            ->assertOk()
            ->assertDontSee('>Réserver<', false);
    }

    public function test_fiche_client_reservee_aux_partenaires(): void
    {
        $client = Utilisateur::factory()->create();

        $this->get('/Clients/'.$client->id)->assertRedirect(); // visiteur : vers la connexion
        $this->actingAs(Utilisateur::factory()->create())->get('/Clients/'.$client->id)->assertForbidden();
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
        $partenaire = Utilisateur::factory()->partenaire()->create();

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

        $this->actingAs(Utilisateur::factory()->partenaire()->create())
            ->get('/Clients/'.$client->id)
            ->assertOk()
            ->assertSee('2')
            ->assertSee('objets loués');
    }
}
