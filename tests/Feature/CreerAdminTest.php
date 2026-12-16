<?php

namespace Tests\Feature;

use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

// Commande sharemony:creer-admin (compte admin avec une vraie adresse).
class CreerAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_commande_cree_un_administrateur(): void
    {
        $this->artisan('sharemony:creer-admin')
            ->expectsQuestion('Adresse email de l\'administrateur', 'admin.reel@example.com')
            ->expectsQuestion('Mot de passe (8 caractères minimum)', 'motdepasse123')
            ->assertSuccessful();

        $admin = Utilisateur::where('email', 'admin.reel@example.com')->first();
        $this->assertNotNull($admin);
        $this->assertTrue($admin->estAdmin());
        $this->assertTrue(Hash::check('motdepasse123', $admin->mot_de_passe));
    }

    public function test_une_adresse_deja_prise_est_refusee(): void
    {
        Utilisateur::factory()->create(['email' => 'deja@example.com']);

        $this->artisan('sharemony:creer-admin')
            ->expectsQuestion('Adresse email de l\'administrateur', 'deja@example.com')
            ->expectsQuestion('Mot de passe (8 caractères minimum)', 'motdepasse123')
            ->assertFailed();

        $this->assertSame(1, Utilisateur::where('email', 'deja@example.com')->count());
    }

    public function test_un_mot_de_passe_trop_court_est_refuse(): void
    {
        $this->artisan('sharemony:creer-admin')
            ->expectsQuestion('Adresse email de l\'administrateur', 'admin.reel@example.com')
            ->expectsQuestion('Mot de passe (8 caractères minimum)', 'court')
            ->assertFailed();

        $this->assertNull(Utilisateur::where('email', 'admin.reel@example.com')->first());
    }
}
