<?php

namespace Tests\Feature;

use App\Models\Avis;
use App\Models\Categorie;
use App\Models\Objet;
use App\Models\Photo;
use App\Models\Reservation;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

// Contrôle de sécurité (fiche docs/securite.md) : les points qui n'avaient pas encore leur test.
class SecuriteTest extends TestCase
{
    use RefreshDatabase;

    // Point 1 : une erreur rare (ici 405) affiche aussi une page Sharemony, sans détail technique.
    public function test_une_methode_refusee_affiche_la_page_d_erreur_de_sharemony(): void
    {
        $this->delete('/Recherche')
            ->assertStatus(405)
            ->assertSee('Hors tempo.')
            ->assertDontSee('MethodNotAllowedHttpException')
            ->assertDontSee('vendor/laravel');
    }

    // Point 5 : au 6e essai dans la minute, la connexion est bloquée.
    public function test_la_connexion_est_bloquee_apres_cinq_essais(): void
    {
        Utilisateur::factory()->create(['email' => 'cible@test.ma']);

        for ($i = 1; $i <= 5; $i++) {
            $this->post('/Utilisateurs/connexion', ['email' => 'cible@test.ma', 'mot_de_passe' => 'mauvais'])
                ->assertSessionHasErrors(['email' => 'Identifiants incorrects.']);
        }

        $this->post('/Utilisateurs/connexion', ['email' => 'cible@test.ma', 'mot_de_passe' => 'mauvais'])
            ->assertSessionHasErrors(['email' => 'Trop de tentatives de connexion. Réessayez dans une minute.']);
    }

    // Point 5 : le code à six chiffres accepte 5 essais par minute, puis 429.
    public function test_le_code_a_six_chiffres_est_bloque_apres_cinq_essais(): void
    {
        Mail::fake();
        Utilisateur::factory()->create(['email' => 'cible@test.ma', 'mot_de_passe' => 'password1234']);
        $this->post('/Utilisateurs/connexion', ['email' => 'cible@test.ma', 'mot_de_passe' => 'password1234'])
            ->assertRedirect('/Utilisateurs/code');

        for ($i = 1; $i <= 5; $i++) {
            $this->post('/Utilisateurs/code', ['code' => '000000'])->assertStatus(302);
        }

        $this->post('/Utilisateurs/code', ['code' => '000000'])->assertStatus(429);
        $this->assertGuest();
    }

    // Point 8 : un fichier PHP renommé en .jpg n'est pas une image, il est refusé.
    public function test_un_fichier_php_deguise_en_photo_est_refuse(): void
    {
        Storage::fake();
        $membre = Utilisateur::factory()->create();

        $this->actingAs($membre)->post('/Objets/ajouter', [
            'titre' => 'Guitare piégée',
            'id_categorie' => Categorie::firstOrCreate(['nom' => 'Cordes'])->id,
            'etat' => 'bon',
            'prix_jour' => 50,
            'caution' => 300,
            'description' => 'Test de sécurité.',
            'photos' => [$this->fichierPhpDeguise()],
            'date_debut_dispo' => today()->format('Y-m-d'),
            'date_fin_dispo' => today()->addMonth()->format('Y-m-d'),
            'ville' => 'Tétouan',
        ])->assertSessionHasErrors('photos.0');

        $this->assertDatabaseCount('objet', 0);
        $this->assertDatabaseCount('photo', 0);
    }

    // Un vrai fichier contenant du PHP, nommé photo.jpg : son type est lu dans le contenu, pas dans le nom.
    private function fichierPhpDeguise(): UploadedFile
    {
        $chemin = tempnam(sys_get_temp_dir(), 'piege');
        file_put_contents($chemin, '<?php echo "pirate"; ?>');

        return new UploadedFile($chemin, 'photo.jpg', 'image/jpeg', null, true);
    }

    // Point 9 : du HTML dans une annonce ou un avis est affiché comme du texte (Blade {{ }}).
    public function test_le_html_d_une_annonce_et_d_un_avis_est_affiche_comme_du_texte(): void
    {
        $objet = Objet::factory()->create([
            'titre' => '<script>alert(1)</script>',
            'description' => '<img src=x onerror=alert(2)>',
        ]);
        $client = Utilisateur::factory()->create();

        $reservation = new Reservation([
            'id_objet' => $objet->id,
            'id_client' => $client->id,
            'date_debut' => today()->subDays(5),
            'date_fin' => today()->subDays(3),
            'prix_total' => 75,
        ]);
        $reservation->statut = 'terminee';
        $reservation->save();

        Avis::create([
            'id_reservation' => $reservation->id,
            'id_auteur' => $client->id,
            'type' => 'client_vers_partenaire',
            'note_etat' => 5,
            'note_sympathie' => 5,
            'commentaire' => '<script>alert(3)</script>',
            'publie' => true,
        ]);

        $this->get('/Annonces/'.$objet->id)
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('<img src=x onerror=alert(2)>', false)
            ->assertDontSee('<script>alert(3)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertSee('&lt;script&gt;alert(3)&lt;/script&gt;', false);
    }

    // Point 10 : une injection SQL dans la recherche ne renvoie rien de plus (requêtes Eloquent liées).
    public function test_une_injection_sql_dans_la_recherche_n_a_aucun_effet(): void
    {
        Objet::factory()->create();
        $periode = [
            'debut' => now()->addDays(10)->toDateString(),
            'fin' => now()->addDays(12)->toDateString(),
        ];

        $this->getJson('/Recherche/filtrer?'.http_build_query($periode + ['ville' => 'Tétouan']))
            ->assertOk()->assertJsonPath('total', 1);

        $this->getJson('/Recherche/filtrer?'.http_build_query($periode + ['ville' => "' OR 1=1 -- "]))
            ->assertOk()->assertJsonPath('total', 0);

        $this->assertDatabaseCount('objet', 1);
    }

    // Point 12 : les photos sont rangées hors du dossier public et passent par /Photos/{id}.
    public function test_les_photos_ne_sont_pas_dans_le_dossier_public(): void
    {
        Storage::fake();
        $objet = Objet::factory()->create();
        $chemin = UploadedFile::fake()->image('violon.jpg')->store('photos/'.$objet->id);
        $photo = Photo::create(['id_objet' => $objet->id, 'chemin' => $chemin, 'ordre' => 1]);

        $this->assertFileDoesNotExist(public_path($chemin));
        $this->assertFileDoesNotExist(public_path('storage/'.$chemin));
        $this->assertContains($this->get('/storage/'.$chemin)->status(), [403, 404]); // pas d'accès direct
        $this->get('/Photos/'.$photo->id)->assertOk();
    }
}
