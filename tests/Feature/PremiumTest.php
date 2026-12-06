<?php

namespace Tests\Feature;

use App\Models\Categorie;
use App\Models\Objet;
use App\Models\Premium;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PremiumTest extends TestCase
{
    use RefreshDatabase;

    private Utilisateur $partenaire;

    private Objet $objet;

    protected function setUp(): void
    {
        parent::setUp();

        $this->partenaire = Utilisateur::create([
            'email' => 'partenaire@test.ma', 'mot_de_passe' => 'motdepasse123',
            'role' => 'membre', 'surnom' => 'farah', 'ville' => 'Tétouan', 'actif' => true,
        ]);

        $this->objet = Objet::create([
            'id_partenaire' => $this->partenaire->id,
            'id_categorie' => Categorie::create(['nom' => 'Cordes'])->id,
            'titre' => 'Oud', 'description' => 'Oud oriental', 'etat' => 'bon',
            'prix_jour' => 40, 'ville' => 'Tétouan',
            'date_debut_dispo' => today(), 'date_fin_dispo' => today()->addMonth(),
        ]);
    }

    public function test_durees_7_15_30_seulement(): void
    {
        $this->actingAs($this->partenaire)
            ->post('/Objets/premium/'.$this->objet->id, ['duree' => 10])
            ->assertSessionHasErrors('duree');

        $this->actingAs($this->partenaire)
            ->post('/Objets/premium/'.$this->objet->id, ['duree' => 7])
            ->assertRedirect('/Objets/mesAnnonces');

        $premium = Premium::first();
        $this->assertSame(today()->addDays(7)->toDateString(), $premium->date_fin->toDateString());
    }

    public function test_prolongation_d_une_option_en_cours(): void
    {
        $this->actingAs($this->partenaire)->post('/Objets/premium/'.$this->objet->id, ['duree' => 7]);
        $this->actingAs($this->partenaire)->post('/Objets/premium/'.$this->objet->id, ['duree' => 15]);

        $this->assertSame(1, Premium::count());
        $this->assertSame(today()->addDays(22)->toDateString(), Premium::first()->date_fin->toDateString());
    }

    public function test_autre_partenaire_refuse(): void
    {
        $autre = Utilisateur::create([
            'email' => 'autre@test.ma', 'mot_de_passe' => 'motdepasse123',
            'role' => 'membre', 'surnom' => 'autre', 'ville' => 'Tanger', 'actif' => true,
        ]);

        $this->actingAs($autre)->get('/Objets/premium/'.$this->objet->id)->assertForbidden();
        $this->actingAs($autre)->post('/Objets/premium/'.$this->objet->id, ['duree' => 7])->assertForbidden();
    }

    public function test_page_premium_s_affiche(): void
    {
        $this->actingAs($this->partenaire)
            ->get('/Objets/premium/'.$this->objet->id)
            ->assertOk()
            ->assertSee('Votre oud en première page.');
    }

    // RG-12 : pas de premium sur une annonce archivée ou retirée
    public function test_premium_refuse_sur_annonce_archivee_ou_retiree(): void
    {
        foreach (['archivee', 'retiree'] as $statut) {
            $this->objet->statut = $statut;
            $this->objet->save();

            $this->actingAs($this->partenaire)->get('/Objets/premium/'.$this->objet->id)
                ->assertRedirect('/Objets/mesAnnonces');
            $this->actingAs($this->partenaire)->post('/Objets/premium/'.$this->objet->id, ['duree' => 7])
                ->assertRedirect('/Objets/mesAnnonces')
                ->assertSessionHas('erreur');
        }

        $this->assertDatabaseCount('premium', 0);
    }
}
