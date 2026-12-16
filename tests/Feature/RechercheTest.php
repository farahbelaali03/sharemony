<?php

namespace Tests\Feature;

use App\Models\Categorie;
use App\Models\Objet;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class RechercheTest extends TestCase
{
    use RefreshDatabase;

    private function periode(): array
    {
        return [
            'ville' => 'Tétouan',
            'debut' => now()->addDays(10)->toDateString(),
            'fin' => now()->addDays(12)->toDateString(),
        ];
    }

    private function chercher(array $parametres = []): TestResponse
    {
        return $this->getJson('/Recherche/filtrer?'.http_build_query(array_merge($this->periode(), $parametres)));
    }

    private function reserver(Objet $objet, string $statut, int $debutDans, int $finDans): int
    {
        return DB::table('reservation')->insertGetId([
            'id_objet' => $objet->id,
            'id_client' => Utilisateur::factory()->create()->id,
            'date_debut' => now()->addDays($debutDans)->toDateString(),
            'date_fin' => now()->addDays($finDans)->toDateString(),
            'prix_total' => 100,
            'statut' => $statut,
        ]);
    }

    // RG-03 : un objet réservé (en attente ou confirmé) sur la période disparaît de la recherche.
    public function test_seuls_les_objets_libres_sur_toute_la_periode_sont_renvoyes(): void
    {
        Objet::factory()->create(['titre' => 'Objet libre']);
        $occupe = Objet::factory()->create(['titre' => 'Objet occupé']);
        $this->reserver($occupe, 'confirmee', 11, 13);

        $this->chercher()
            ->assertOk()
            ->assertJsonCount(1, 'objets')
            ->assertJsonPath('objets.0.titre', 'Objet libre');
    }

    // RG-03 : une réservation refusée ou annulée ne bloque pas les dates.
    public function test_une_reservation_refusee_ne_bloque_pas_les_dates(): void
    {
        $objet = Objet::factory()->create();
        $this->reserver($objet, 'refusee', 10, 12);

        $this->chercher()->assertJsonCount(1, 'objets');
    }

    // L'objet doit être disponible sur toute la période demandée.
    public function test_objet_hors_de_sa_periode_de_disponibilite_est_exclu(): void
    {
        Objet::factory()->create(['date_fin_dispo' => now()->addDays(11)->toDateString()]);

        $this->chercher()->assertJsonCount(0, 'objets');
    }

    // RG-11 : une annonce archivée n'apparaît plus dans la recherche.
    public function test_annonce_archivee_absente_de_la_recherche(): void
    {
        $objet = Objet::factory()->create();
        DB::table('objet')->where('id', $objet->id)->update(['statut' => 'archivee']);

        $this->chercher()->assertJsonCount(0, 'objets');
    }

    public function test_filtre_de_prix(): void
    {
        Objet::factory()->create(['titre' => 'Pas cher', 'prix_jour' => 30]);
        Objet::factory()->create(['titre' => 'Cher', 'prix_jour' => 200]);

        $this->chercher(['prixMax' => 100])
            ->assertJsonCount(1, 'objets')
            ->assertJsonPath('objets.0.titre', 'Pas cher');
    }

    public function test_filtre_de_categorie(): void
    {
        $cordes = Categorie::factory()->create(['nom' => 'Cordes']);
        Objet::factory()->create(['titre' => 'Violon', 'id_categorie' => $cordes->id]);
        Objet::factory()->create(['titre' => 'Autre']);

        $this->chercher(['categorie' => $cordes->id])
            ->assertJsonCount(1, 'objets')
            ->assertJsonPath('objets.0.titre', 'Violon');
    }

    // EF-13 : filtre de note de l'objet, calculé sur les avis publiés uniquement (RG-09, RG-10).
    public function test_filtre_de_note_de_l_objet(): void
    {
        $note = Objet::factory()->create(['titre' => 'Bien noté']);
        Objet::factory()->create(['titre' => 'Sans avis']);

        $idReservation = $this->reserver($note, 'terminee', -5, -3);
        DB::table('avis')->insert([
            'id_reservation' => $idReservation,
            'id_auteur' => DB::table('reservation')->where('id', $idReservation)->value('id_client'),
            'type' => 'client_vers_partenaire',
            'note_etat' => 5,
            'note_sympathie' => 5,
            'publie' => true,
        ]);

        $this->chercher(['noteObjetMin' => 4])
            ->assertJsonCount(1, 'objets')
            ->assertJsonPath('objets.0.titre', 'Bien noté')
            ->assertJsonPath('objets.0.noteObjet', 5);
    }

    // Pagination : 12 objets par page.
    public function test_pagination_par_douze(): void
    {
        Objet::factory()->count(13)->create();

        $this->chercher()
            ->assertJsonCount(12, 'objets')
            ->assertJsonPath('total', 13)
            ->assertJsonPath('dernierePage', 2);

        $this->chercher(['page' => 2])->assertJsonCount(1, 'objets');
    }

    // RG-04 : début passé ou fin avant le début refusés par le serveur.
    public function test_dates_invalides_refusees(): void
    {
        $this->chercher(['debut' => now()->subDay()->toDateString()])->assertStatus(422);
        $this->chercher(['fin' => now()->addDays(5)->toDateString()])->assertStatus(422);
    }

    // La réponse JSON ne contient jamais de données personnelles (RG-06).
    public function test_la_reponse_json_contient_les_donnees_attendues_sans_donnees_personnelles(): void
    {
        Objet::factory()->create();

        $reponse = $this->chercher()->assertOk();
        $reponse->assertJsonStructure([
            'objets' => [['id', 'titre', 'categorie', 'prixJour', 'total', 'noteObjet', 'ville', 'surnom', 'notePartenaire', 'lien']],
            'page', 'total', 'dernierePage',
        ]);
        $this->assertStringNotContainsString('@', $reponse->getContent());
        $reponse->assertJsonPath('objets.0.total', 75); // 3 jours (dates incluses) × 25 DH
    }

    public function test_l_accueil_affiche_les_annonces_premium_actives(): void
    {
        $premium = Objet::factory()->create(['titre' => 'Objet premium']);
        Objet::factory()->create(['titre' => 'Objet ordinaire']);
        DB::table('premium')->insert([
            'id_objet' => $premium->id,
            'duree_jours' => 7,
            'date_debut' => now()->toDateString(),
            'date_fin' => now()->addDays(7)->toDateString(),
            'actif' => true,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Objet premium')
            ->assertDontSee('Objet ordinaire');
    }

    // Prix minimum supérieur au prix maximum : refusé.
    public function test_prix_min_superieur_au_prix_max_refuse(): void
    {
        $this->chercher(['prixMin' => 100, 'prixMax' => 50])->assertStatus(422);
    }

    // Dates inversées depuis l'accueil : retour à l'accueil avec un message d'erreur.
    public function test_dates_inversees_depuis_l_accueil_renvoient_une_erreur(): void
    {
        $this->from('/')
            ->get('/Recherche?debut='.now()->addDays(5)->toDateString().'&fin='.now()->addDays(3)->toDateString())
            ->assertRedirect('/')
            ->assertSessionHasErrors('fin');
    }

    // Navigation rapide sur la page d'accueil (ancres #barre-recherche, #familles, #a-la-une) et suggestions de villes.
    public function test_l_accueil_affiche_les_ancres_de_navigation_rapide(): void
    {
        $premium = Objet::factory()->create();
        DB::table('premium')->insert([
            'id_objet' => $premium->id,
            'duree_jours' => 7,
            'date_debut' => now()->toDateString(),
            'date_fin' => now()->addDays(7)->toDateString(),
            'actif' => true,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('href="#barre-recherche"', false)
            ->assertSee('href="#familles"', false)
            ->assertSee('href="#a-la-une"', false)
            ->assertSee('id="a-la-une"', false)
            ->assertSee('id="villes-maroc"', false);
    }

    // Les ancres de l'accueil ne polluent pas le menu des autres pages.
    public function test_les_ancres_d_accueil_sont_absentes_sur_la_recherche(): void
    {
        $this->get('/Recherche')
            ->assertOk()
            ->assertDontSee('href="#familles"', false)
            ->assertDontSee('href="#a-la-une"', false);
    }

    // Membre connecté : le menu regroupe les liens personnels dans « Mon espace » et masque les ancres d'accueil.
    public function test_un_membre_connecte_voit_le_menu_espace_sans_ancres_d_accueil(): void
    {
        $membre = Utilisateur::factory()->create(['role' => 'membre']);

        $this->actingAs($membre)
            ->get('/')
            ->assertOk()
            ->assertSee('id="bouton-espace"', false)
            ->assertSee('href="'.url('/Abonnements').'"', false)
            ->assertDontSee('href="#barre-recherche"', false)
            ->assertDontSee('href="#familles"', false)
            ->assertDontSee('href="#a-la-une"', false);
    }

    // Administrateur connecté : conserve le lien direct vers son profil dans le menu du haut.
    public function test_un_admin_connecte_voit_le_lien_mon_profil(): void
    {
        $admin = Utilisateur::factory()->create(['role' => 'admin']);

        $html = $this->actingAs($admin)
            ->get('/')
            ->assertOk()
            ->getContent();

        $entete = strstr($html, '</header>', true) ?: '';
        $this->assertStringContainsString('href="'.url('/Admin').'"', $entete);
        $this->assertStringContainsString('href="'.url('/Utilisateurs/profil').'"', $entete);
    }
}