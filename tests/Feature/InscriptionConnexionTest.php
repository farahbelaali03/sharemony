<?php

namespace Tests\Feature;

use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class InscriptionConnexionTest extends TestCase
{
    use RefreshDatabase;

   private function donneesInscription(array $surcharge = []): array
{
    return array_merge([
        'surnom' => 'amal',
        'nom' => 'Mnahaj',
        'prenom' => 'Amal',
        'email' => 'amal@example.com',
        'mot_de_passe' => 'motdepasse123',
        'mot_de_passe_confirmation' => 'motdepasse123',
        'role' => 'client',
        'ville' => 'Tétouan',
    ], $surcharge);
}

    private function creerUtilisateur(array $surcharge = []): Utilisateur
    {
        return Utilisateur::create(array_merge([
            'surnom' => 'amal',
            'email' => 'amal@example.com',
            'mot_de_passe' => 'motdepasse123',
            'role' => 'client',
        ], $surcharge));
    }

    public function test_inscription_valide_cree_un_compte(): void
    {
       $this->post('/Utilisateurs/inscription', $this->donneesInscription())
    ->assertSessionHasNoErrors()
    ->assertRedirect('/');

        $this->assertDatabaseHas('utilisateur', [
            'email' => 'amal@example.com',
            'role' => 'client',
        ]);
    }

    public function test_mot_de_passe_est_hache(): void
    {
        $this->post('/Utilisateurs/inscription', $this->donneesInscription());

        $utilisateur = Utilisateur::where('email', 'amal@example.com')->first();
        $this->assertNotEquals('motdepasse123', $utilisateur->getRawOriginal('mot_de_passe'));
        $this->assertTrue(Hash::check('motdepasse123', $utilisateur->mot_de_passe));
    }

    public function test_email_unique_refuse(): void
    {
        $this->creerUtilisateur(['email' => 'amal@example.com']);

        $this->post('/Utilisateurs/inscription', $this->donneesInscription())
            ->assertSessionHasErrors('email');

        $this->assertDatabaseCount('utilisateur', 1);
    }

    public function test_mot_de_passe_trop_court_refuse(): void
    {
        $this->post('/Utilisateurs/inscription', $this->donneesInscription([
            'mot_de_passe' => 'court',
            'mot_de_passe_confirmation' => 'court',
        ]))->assertSessionHasErrors('mot_de_passe');

        $this->assertDatabaseCount('utilisateur', 0);
    }

    public function test_inscription_admin_refusee(): void
    {
        $this->post('/Utilisateurs/inscription', $this->donneesInscription(['role' => 'admin']))
            ->assertSessionHasErrors('role');

        $this->assertDatabaseCount('utilisateur', 0);
    }

    public function test_connexion_valide(): void
    {
        $this->creerUtilisateur();

        $this->post('/Utilisateurs/connexion', [
            'email' => 'amal@example.com',
            'mot_de_passe' => 'motdepasse123',
        ])->assertRedirect();

        $this->assertAuthenticated();
    }

    public function test_mauvais_mot_de_passe_refuse(): void
    {
        $this->creerUtilisateur();

        $this->post('/Utilisateurs/connexion', [
            'email' => 'amal@example.com',
            'mot_de_passe' => 'mauvais-mot-de-passe',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_compte_desactive_ne_peut_pas_se_connecter(): void
    {
        $this->creerUtilisateur(['actif' => false]);

        $this->post('/Utilisateurs/connexion', [
            'email' => 'amal@example.com',
            'mot_de_passe' => 'motdepasse123',
        ]);

        $this->assertGuest();
    }

    public function test_visiteur_redirige_vers_connexion(): void
    {
        Route::middleware('auth')->get('/test-protege', fn () => 'ok');

        $this->get('/test-protege')->assertRedirect(route('login'));
    }

    public function test_partenaire_refuse_sur_route_client(): void
    {
        Route::middleware(['auth', 'role:client'])->get('/test-client', fn () => 'ok');

        $partenaire = $this->creerUtilisateur(['role' => 'partenaire']);

        $this->actingAs($partenaire)->get('/test-client')->assertForbidden();
    }

    public function test_compte_desactive_refuse_sur_route_protegee(): void
    {
        Route::middleware(['auth', 'role:client'])->get('/test-desactive', fn () => 'ok');

        $inactif = $this->creerUtilisateur(['actif' => false]);

        $this->actingAs($inactif)->get('/test-desactive')->assertForbidden();
    }
}
