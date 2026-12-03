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

    // EF-15 : la fiche d'un objet géolocalisé contient sa position.
    public function test_la_fiche_affiche_la_carte_de_l_objet(): void
    {
        $objet = Objet::factory()->create(['latitude' => 35.5785, 'longitude' => -5.3684]);

        $this->get('/Annonces/'.$objet->id)
            ->assertOk()
            ->assertSee('id="carte-fiche"', false)
            ->assertSee('data-latitude="35.5785000"', false);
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
