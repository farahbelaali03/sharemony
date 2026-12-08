<?php

namespace Tests\Feature;

use App\Mail\CodeConnexion;
use App\Mail\LienMotDePasse;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MotDePasseTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function membre(): Utilisateur
    {
        return Utilisateur::factory()->create(['email' => 'a@test.ma', 'mot_de_passe' => 'password1234']);
    }

    // Récupère le jeton envoyé dans le dernier email de réinitialisation
    private function jetonEnvoye(): string
    {
        $jeton = null;
        Mail::assertSent(LienMotDePasse::class, function (LienMotDePasse $mail) use (&$jeton) {
            $jeton = $mail->token;

            return true;
        });

        return $jeton;
    }

    public function test_la_page_s_affiche(): void
    {
        $this->get('/Utilisateurs/motDePasseOublie')->assertOk();
    }

    public function test_email_existant_recoit_un_lien(): void
    {
        Mail::fake();
        $this->membre();

        $this->post('/Utilisateurs/motDePasseOublie', ['email' => 'a@test.ma'])
            ->assertSessionHas('succes');

        Mail::assertSent(LienMotDePasse::class, fn ($m) => $m->hasTo('a@test.ma'));
    }

    // EF-04 : même réponse pour un email inconnu, aucun email envoyé
    public function test_email_inconnu_meme_message_aucun_email(): void
    {
        Mail::fake();

        $this->post('/Utilisateurs/motDePasseOublie', ['email' => 'inconnu@test.ma'])
            ->assertSessionHas('succes');

        Mail::assertNothingSent();
    }

    public function test_bon_jeton_change_le_mot_de_passe(): void
    {
        Mail::fake();
        $this->membre();

        $this->post('/Utilisateurs/motDePasseOublie', ['email' => 'a@test.ma']);

        $this->post('/Utilisateurs/reinitialiser', [
            'token' => $this->jetonEnvoye(),
            'email' => 'a@test.ma',
            'password' => 'nouveau12345',
            'password_confirmation' => 'nouveau12345',
        ])->assertRedirect('/Utilisateurs/connexion');

        // le nouveau mot de passe fonctionne (puis l'étape du code 2FA)
        $this->post('/Utilisateurs/connexion', ['email' => 'a@test.ma', 'mot_de_passe' => 'nouveau12345'])
            ->assertRedirect('/Utilisateurs/code');
        Mail::assertSent(CodeConnexion::class);
    }

    public function test_mauvais_jeton_refuse_et_ancien_mot_de_passe_marche_encore(): void
    {
        Mail::fake();
        $this->membre();

        $this->post('/Utilisateurs/motDePasseOublie', ['email' => 'a@test.ma']);

        $this->post('/Utilisateurs/reinitialiser', [
            'token' => 'jeton-faux',
            'email' => 'a@test.ma',
            'password' => 'nouveau12345',
            'password_confirmation' => 'nouveau12345',
        ])->assertSessionHasErrors('email');

        $this->post('/Utilisateurs/connexion', ['email' => 'a@test.ma', 'mot_de_passe' => 'password1234'])
            ->assertRedirect('/Utilisateurs/code');
    }

    public function test_jeton_de_plus_de_soixante_minutes_refuse(): void
    {
        Mail::fake();
        Carbon::setTestNow(now());
        $this->membre();

        $this->post('/Utilisateurs/motDePasseOublie', ['email' => 'a@test.ma']);
        $jeton = $this->jetonEnvoye();

        Carbon::setTestNow(now()->addMinutes(61));

        $this->post('/Utilisateurs/reinitialiser', [
            'token' => $jeton,
            'email' => 'a@test.ma',
            'password' => 'nouveau12345',
            'password_confirmation' => 'nouveau12345',
        ])->assertSessionHasErrors('email');
    }
}
