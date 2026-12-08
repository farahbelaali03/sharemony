<?php

namespace Tests\Feature;

use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfilUtilisateurTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_visiteur_est_renvoye_vers_la_connexion(): void
    {
        $this->get('/Utilisateurs/profil')->assertRedirect('/Utilisateurs/connexion');
    }

    public function test_modifier_ses_informations(): void
    {
        $membre = Utilisateur::factory()->create(['email' => 'a@test.ma']);

        $this->actingAs($membre)->post('/Utilisateurs/profil', [
            'surnom' => 'nouveau', 'nom' => 'Benali', 'prenom' => 'Amal',
            'telephone' => '0600111222', 'adresse' => '3 rue X', 'ville' => 'Rabat',
        ])->assertSessionHasNoErrors();

        $membre->refresh();
        $this->assertEquals('nouveau', $membre->surnom);
        $this->assertEquals('Rabat', $membre->ville);
        $this->assertEquals('a@test.ma', $membre->email);
    }

    public function test_changer_le_mot_de_passe_avec_l_ancien(): void
    {
        $membre = Utilisateur::factory()->create(['mot_de_passe' => 'password1234']);

        $this->actingAs($membre)->post('/Utilisateurs/profil', [
            'surnom' => $membre->surnom, 'prenom' => 'Amal',
            'mot_de_passe_actuel' => 'password1234',
            'nouveau_mot_de_passe' => 'nouveau12345',
            'nouveau_mot_de_passe_confirmation' => 'nouveau12345',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('nouveau12345', $membre->fresh()->mot_de_passe));
    }

    public function test_ancien_mot_de_passe_faux_refuse(): void
    {
        $membre = Utilisateur::factory()->create(['mot_de_passe' => 'password1234']);

        $this->actingAs($membre)->post('/Utilisateurs/profil', [
            'surnom' => $membre->surnom, 'prenom' => 'Amal',
            'mot_de_passe_actuel' => 'faux-mot-de-passe',
            'nouveau_mot_de_passe' => 'nouveau12345',
            'nouveau_mot_de_passe_confirmation' => 'nouveau12345',
        ])->assertSessionHasErrors('mot_de_passe_actuel');

        $this->assertTrue(Hash::check('password1234', $membre->fresh()->mot_de_passe));
    }
}
