<?php

namespace Tests\Feature;

use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfilTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_visiteur_est_redirige_vers_la_connexion(): void
    {
        $this->get('/Utilisateurs/profil')
            ->assertRedirect('/Utilisateurs/connexion');
    }

    public function test_modifier_ses_infos_enregistre_en_base(): void
    {
        $utilisateur = Utilisateur::factory()->create([
            'email' => 'initial@example.com',
        ]);

        $reponse = $this->actingAs($utilisateur)->post('/Utilisateurs/profil', [
            'surnom' => 'NouveauSurnom',
            'nom' => 'Alaoui',
            'prenom' => 'Sara',
            'telephone' => '0612345678',
            'adresse' => '12 Rue des Oliviers',
            'ville' => 'Tétouan',
        ]);

        $reponse->assertRedirect('/Utilisateurs/profil');
        $this->assertDatabaseHas('utilisateur', [
            'id' => $utilisateur->id,
            'surnom' => 'NouveauSurnom',
            'nom' => 'Alaoui',
            'prenom' => 'Sara',
            'telephone' => '0612345678',
            'adresse' => '12 Rue des Oliviers',
            'ville' => 'Tétouan',
        ]);
    }

    public function test_email_envoye_dans_le_formulaire_nest_pas_change(): void
    {
        $utilisateur = Utilisateur::factory()->create([
            'email' => 'origine@example.com',
        ]);

        $this->actingAs($utilisateur)->post('/Utilisateurs/profil', [
            'email' => 'pirate@example.com',
            'surnom' => 'SurnomTest',
            'nom' => 'Alaoui',
            'prenom' => 'Sara',
            'telephone' => '0612345678',
            'adresse' => '12 Rue des Oliviers',
            'ville' => 'Tétouan',
        ])->assertRedirect('/Utilisateurs/profil');

        $this->assertDatabaseHas('utilisateur', [
            'id' => $utilisateur->id,
            'email' => 'origine@example.com',
        ]);
    }

    public function test_champ_obligatoire_vide_renvoie_une_erreur(): void
    {
        $utilisateur = Utilisateur::factory()->create();

        $this->actingAs($utilisateur)->post('/Utilisateurs/profil', [
            'surnom' => '',
            'nom' => '',
            'prenom' => 'Sara',
            'telephone' => '0612345678',
            'adresse' => '12 Rue des Oliviers',
            'ville' => 'Tétouan',
        ])->assertSessionHasErrors(['surnom', 'nom']);
    }

    public function test_bon_ancien_mot_de_passe_change_le_mot_de_passe(): void
    {
        $utilisateur = Utilisateur::factory()->create([
            'mot_de_passe' => Hash::make('ancien1234'),
        ]);

        $this->actingAs($utilisateur)->post('/Utilisateurs/profil/motDePasse', [
            'ancien' => 'ancien1234',
            'nouveau' => 'nouveau1234',
            'nouveau_confirmation' => 'nouveau1234',
        ])->assertRedirect('/Utilisateurs/profil');

        $utilisateur->refresh();
        $this->assertTrue(Hash::check('nouveau1234', $utilisateur->mot_de_passe));
    }

    public function test_mauvais_ancien_mot_de_passe_est_refuse(): void
    {
        $utilisateur = Utilisateur::factory()->create([
            'mot_de_passe' => Hash::make('ancien1234'),
        ]);

        $this->actingAs($utilisateur)->post('/Utilisateurs/profil/motDePasse', [
            'ancien' => 'fauxmotdepasse',
            'nouveau' => 'nouveau1234',
            'nouveau_confirmation' => 'nouveau1234',
        ])->assertSessionHasErrors(['ancien']);

        $utilisateur->refresh();
        $this->assertTrue(Hash::check('ancien1234', $utilisateur->mot_de_passe));
    }

    public function test_le_membre_voit_le_lien_vers_son_profil_public(): void
    {
        $membre = Utilisateur::factory()->create();

        $this->actingAs($membre)->get('/Utilisateurs/profil')
            ->assertOk()
            ->assertSee('Voir mon profil public');
    }

    public function test_ladmin_ne_voit_pas_le_lien_vers_un_profil_public(): void
    {
        $admin = Utilisateur::factory()->admin()->create();

        $this->actingAs($admin)->get('/Utilisateurs/profil')
            ->assertOk()
            ->assertDontSee('Voir mon profil public');
    }
}