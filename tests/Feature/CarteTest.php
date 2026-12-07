<?php

namespace Tests\Feature;

use App\Models\Objet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CarteTest extends TestCase
{
    use RefreshDatabase;

    // EF-15 : la page de résultats charge Leaflet et carte.js.
    public function test_la_page_de_recherche_charge_leaflet(): void
    {
        $this->get('/Recherche')
            ->assertOk()
            ->assertSee('leaflet.min.js', false)
            ->assertSee('js/carte.js', false)
            ->assertSee('id="carte"', false);
    }

    // EF-15 : la fiche d'un objet géolocalisé contient sa position arrondie à 2 décimales (RG-06).
    public function test_la_fiche_affiche_la_carte_de_l_objet(): void
    {
        $objet = Objet::factory()->create(['latitude' => 35.5785, 'longitude' => -5.3684]);

        $this->get('/Annonces/'.$objet->id)
            ->assertOk()
            ->assertSee('id="carte-fiche"', false)
            ->assertSee('data-latitude="35.58"', false);
    }

    // RG-06 : les coordonnées renvoyées par la recherche sont arrondies à 2 décimales et nulles si absentes.
    public function test_le_filtrage_renvoie_des_coordonnees_arrondies(): void
    {
        $avecPosition = Objet::factory()->create(['latitude' => 35.5785, 'longitude' => -5.3684]);
        $sansPosition = Objet::factory()->create(['latitude' => null, 'longitude' => null]);

        $reponse = $this->getJson('/Recherche/filtrer')->assertOk();
        $objets = collect($reponse->json('objets'))->keyBy('id');

        $this->assertSame(35.58, $objets[$avecPosition->id]['latitude']);
        $this->assertSame(-5.37, $objets[$avecPosition->id]['longitude']);
        $this->assertNull($objets[$sansPosition->id]['latitude']);
        $this->assertNull($objets[$sansPosition->id]['longitude']);
    }

    // S-03 : un titre contenant du HTML est échappé dans la page (et inséré avec textContent côté script).
    public function test_un_titre_html_est_echappe_sur_la_fiche(): void
    {
        $objet = Objet::factory()->create(['titre' => '<img src=x onerror=alert(1)>', 'latitude' => 35.5, 'longitude' => -5.3]);

        $this->get('/Annonces/'.$objet->id)
            ->assertOk()
            ->assertDontSee('<img src=x onerror=alert(1)>', false);
    }

    // RG-06 : la carte n'expose que la position de l'objet, jamais l'adresse du propriétaire.
    public function test_la_fiche_n_expose_pas_l_adresse_du_proprietaire(): void
    {
        $objet = Objet::factory()->create(['latitude' => 35.5785, 'longitude' => -5.3684]);

        $this->get('/Annonces/'.$objet->id)->assertDontSee($objet->partenaire->email);
    }
}