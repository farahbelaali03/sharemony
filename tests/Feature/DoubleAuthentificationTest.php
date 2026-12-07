<?php

namespace Tests\Feature;

use App\Mail\CodeConnexion;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class DoubleAuthentificationTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function membre(array $surcharge = []): Utilisateur
    {
        return Utilisateur::factory()->create(array_merge([
            'email' => 'a@test.ma',
            'mot_de_passe' => 'password1234',
        ], $surcharge));
    }

    // Lit le dernier code envoyé par email (le mail le transporte en clair, la base et la session non).
    private function dernierCode(): string
    {
        $code = null;
        Mail::assertSent(CodeConnexion::class, function (CodeConnexion $mail) use (&$code) {
            $code = $mail->code;

            return true;
        });

        return $code;
    }

    // EF-03 : le mot de passe seul ne suffit pas.
    public function test_mot_de_passe_seul_ne_connecte_pas(): void
    {
        Mail::fake();
        $this->membre();

        $this->post('/Utilisateurs/connexion', ['email' => 'a@test.ma', 'mot_de_passe' => 'password1234'])
            ->assertRedirect('/Utilisateurs/code');

        $this->assertGuest();
        Mail::assertSent(CodeConnexion::class);
    }

    public function test_bon_code_ouvre_la_session(): void
    {
        Mail::fake();
        $membre = $this->membre();

        $this->post('/Utilisateurs/connexion', ['email' => 'a@test.ma', 'mot_de_passe' => 'password1234']);
        $this->post('/Utilisateurs/code', ['code' => $this->dernierCode()])
            ->assertRedirect('/');

        $this->assertAuthenticatedAs($membre);
    }

    public function test_mauvais_code_refuse(): void
    {
        Mail::fake();
        $this->membre();

        $this->post('/Utilisateurs/connexion', ['email' => 'a@test.ma', 'mot_de_passe' => 'password1234']);
        $code = $this->dernierCode();
        $mauvais = $code === '000000' ? '111111' : '000000';

        $this->post('/Utilisateurs/code', ['code' => $mauvais])
            ->assertSessionHasErrors('code');

        $this->assertGuest();
    }

    public function test_code_expire_au_bout_de_dix_minutes(): void
    {
        Mail::fake();
        Carbon::setTestNow(now());
        $this->membre();

        $this->post('/Utilisateurs/connexion', ['email' => 'a@test.ma', 'mot_de_passe' => 'password1234']);
        $code = $this->dernierCode();

        Carbon::setTestNow(now()->addMinutes(11));
        $this->post('/Utilisateurs/code', ['code' => $code])
            ->assertRedirect('/Utilisateurs/connexion');

        $this->assertGuest();
    }

    // RG-14 : un code ne sert qu'une seule fois.
    public function test_code_reutilise_refuse(): void
    {
        Mail::fake();
        $this->membre();

        $this->post('/Utilisateurs/connexion', ['email' => 'a@test.ma', 'mot_de_passe' => 'password1234']);
        $code = $this->dernierCode();
        $this->post('/Utilisateurs/code', ['code' => $code]);
        $this->post('/Utilisateurs/deconnexion');

        $this->post('/Utilisateurs/code', ['code' => $code])
            ->assertRedirect('/Utilisateurs/connexion');

        $this->assertGuest();
    }

    public function test_renvoyer_le_code_remplace_l_ancien(): void
    {
        Mail::fake();
        $this->membre();

        $this->post('/Utilisateurs/connexion', ['email' => 'a@test.ma', 'mot_de_passe' => 'password1234']);
        $this->post('/Utilisateurs/code/renvoyer')->assertRedirect();

        Mail::assertSent(CodeConnexion::class, 2);

        $this->post('/Utilisateurs/code', ['code' => $this->dernierCode()])
            ->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function test_compte_desactive_ne_recoit_pas_de_code(): void
    {
        Mail::fake();
        $this->membre(['actif' => false]);

        $this->post('/Utilisateurs/connexion', ['email' => 'a@test.ma', 'mot_de_passe' => 'password1234'])
            ->assertSessionHasErrors('email');

        Mail::assertNothingSent();
        $this->assertGuest();
    }

    public function test_page_code_sans_connexion_renvoie_vers_la_connexion(): void
    {
        $this->get('/Utilisateurs/code')->assertRedirect('/Utilisateurs/connexion');
    }
}
