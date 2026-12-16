<?php

namespace Tests\Feature;

use App\Models\Avis;
use App\Models\Categorie;
use App\Models\Objet;
use App\Models\Reservation;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ObjetTest extends TestCase
{
    use RefreshDatabase;

    private function creerUtilisateur(string $role): Utilisateur
    {
        return Utilisateur::create([
            'email' => $role.rand(1, 99999).'@test.ma',
            'mot_de_passe' => 'motdepasse123',
            'role' => $role,
            'surnom' => 'test_'.$role,
            'ville' => 'Tétouan',
            'actif' => true,
        ]);
    }

    private function donneesAnnonce(int $nbPhotos = 2): array
    {
        $photos = [];
        for ($i = 1; $i <= $nbPhotos; $i++) {
            $photos[] = UploadedFile::fake()->image('photo'.$i.'.jpg');
        }

        return [
            'titre' => 'Guitare acoustique Yamaha',
            'id_categorie' => Categorie::firstOrCreate(['nom' => 'Cordes'])->id,
            'marque' => 'Yamaha',
            'etat' => 'tres_bon',
            'prix_jour' => 50,
            'caution' => 300,
            'description' => 'Guitare avec housse.',
            'photos' => $photos,
            'date_debut_dispo' => today()->format('Y-m-d'),
            'date_fin_dispo' => today()->addMonth()->format('Y-m-d'),
            'ville' => 'Tétouan',
        ];
    }

    public function test_membre_publie_une_annonce_avec_photos(): void
    {
        Storage::fake('local');
        $partenaire = $this->creerUtilisateur('membre');

        $reponse = $this->actingAs($partenaire)->post('/Objets/ajouter', $this->donneesAnnonce(3));

        $reponse->assertRedirect('/Objets/mesAnnonces');
        $objet = Objet::first();
        $this->assertSame($partenaire->id, $objet->id_partenaire);
        $this->assertSame('en_attente', $objet->statut); // en ligne après validation par l'admin
        $this->assertCount(3, $objet->photos);
        Storage::disk('local')->assertExists($objet->photos->first()->chemin);
    }

    public function test_membre_publie_une_annonce_avec_une_ville_autre(): void
    {
        Storage::fake('local');
        $partenaire = $this->creerUtilisateur('membre');

        $donnees = $this->donneesAnnonce(1);
        $donnees['ville'] = 'Chefchaouen';

        $reponse = $this->actingAs($partenaire)->post('/Objets/ajouter', $donnees);

        $reponse->assertRedirect('/Objets/mesAnnonces');
        $objet = Objet::first();
        $this->assertSame('Chefchaouen', $objet->ville);

        // Vérifie aussi que le formulaire de modification présélectionne bien « Autre… »
        $this->actingAs($partenaire)->get('/Objets/modifier/'.$objet->id)
            ->assertOk()
            ->assertSee('value="__autre__" selected', false)
            ->assertSee('Chefchaouen');
    }

    // seul l'administrateur ne publie pas : tout membre peut publier
    public function test_admin_ne_peut_pas_publier(): void
    {
        $admin = $this->creerUtilisateur('admin');

        $this->actingAs($admin)->get('/Objets/ajouter')->assertForbidden();
        $this->actingAs($admin)->post('/Objets/ajouter', $this->donneesAnnonce())->assertForbidden();
    }

    public function test_zero_ou_six_photos_refusees(): void
    {
        $partenaire = $this->creerUtilisateur('membre');

        $this->actingAs($partenaire)->post('/Objets/ajouter', $this->donneesAnnonce(0))->assertSessionHasErrors('photos');
        $this->actingAs($partenaire)->post('/Objets/ajouter', $this->donneesAnnonce(6))->assertSessionHasErrors('photos');
        $this->assertSame(0, Objet::count());
    }

    public function test_photo_trop_lourde_ou_mauvais_format_refusee(): void
    {
        $partenaire = $this->creerUtilisateur('membre');

        $donnees = $this->donneesAnnonce(0);
        $donnees['photos'] = [UploadedFile::fake()->image('grosse.jpg')->size(3000)];
        $this->actingAs($partenaire)->post('/Objets/ajouter', $donnees)->assertSessionHasErrors('photos.0');

        $donnees['photos'] = [UploadedFile::fake()->create('photo3.gif', 100, 'image/gif')];
        $this->actingAs($partenaire)->post('/Objets/ajouter', $donnees)->assertSessionHasErrors('photos.0');
    }

    public function test_mes_annonces_affiche_seulement_mes_objets(): void
    {
        Storage::fake('local');
        $moi = $this->creerUtilisateur('membre');
        $autre = $this->creerUtilisateur('membre');
        $this->actingAs($moi)->post('/Objets/ajouter', $this->donneesAnnonce(1));

        $this->actingAs($moi)->get('/Objets/mesAnnonces')->assertOk()->assertSee('Guitare acoustique Yamaha');
        $this->actingAs($autre)->get('/Objets/mesAnnonces')->assertOk()->assertDontSee('Guitare acoustique Yamaha');
    }

    public function test_archiver_mon_annonce_et_pas_celle_d_un_autre(): void
    {
        Storage::fake('local');
        $moi = $this->creerUtilisateur('membre');
        $autre = $this->creerUtilisateur('membre');
        $objet = Objet::factory()->create(['id_partenaire' => $moi->id, 'titre' => 'Guitare acoustique Yamaha']);

        $this->actingAs($autre)->post('/Objets/archiver/'.$objet->id)->assertForbidden();
        $this->actingAs($moi)->post('/Objets/archiver/'.$objet->id)->assertRedirect('/Objets/mesAnnonces');

        $this->assertSame('archivee', $objet->fresh()->statut);
        $this->actingAs($moi)->get('/Objets/mesAnnonces?onglet=archivees')->assertSee('Guitare acoustique Yamaha');
    }

    // une annonce en attente (ou retirée) ne s'archive pas : sinon « Republier » la mettrait en ligne sans validation
    public function test_annonce_en_attente_ne_s_archive_pas(): void
    {
        $moi = $this->creerUtilisateur('membre');
        $objet = Objet::factory()->create(['id_partenaire' => $moi->id, 'statut' => 'en_attente']);

        $this->actingAs($moi)->post('/Objets/archiver/'.$objet->id)->assertSessionHas('erreur');

        $this->assertSame('en_attente', $objet->fresh()->statut);
    }

    public function test_annonce_refusee_corrigee_repasse_en_validation(): void
    {
        $moi = $this->creerUtilisateur('membre');
        $objet = Objet::factory()->create(['id_partenaire' => $moi->id, 'statut' => 'refusee']);
        $donnees = $this->donneesAnnonce(0);
        unset($donnees['photos']);

        $this->actingAs($moi)->get('/Objets/mesAnnonces?onglet=archivees')
            ->assertSee('Refusée par l\'administration', false)
            ->assertSee('Corriger');
        $this->actingAs($moi)->post('/Objets/modifier/'.$objet->id, $donnees)
            ->assertRedirect('/Objets/mesAnnonces')
            ->assertSessionHas('succes');

        $this->assertSame('en_attente', $objet->fresh()->statut);
        $this->actingAs($moi)->get('/Objets/mesAnnonces')->assertSee('En attente de validation');
    }

    public function test_modifier_mon_annonce_sans_changer_les_photos(): void
    {
        Storage::fake('local');
        $moi = $this->creerUtilisateur('membre');
        $this->actingAs($moi)->post('/Objets/ajouter', $this->donneesAnnonce(2));
        $objet = Objet::first();

        $this->actingAs($moi)->get('/Objets/modifier/'.$objet->id)->assertOk()->assertSee('Guitare acoustique Yamaha');

        $donnees = $this->donneesAnnonce(0);
        unset($donnees['photos']);
        $donnees['titre'] = 'Guitare classique Yamaha';
        $donnees['prix_jour'] = 70;

        $this->actingAs($moi)->post('/Objets/modifier/'.$objet->id, $donnees)->assertRedirect('/Objets/mesAnnonces');

        $objet->refresh();
        $this->assertSame('Guitare classique Yamaha', $objet->titre);
        $this->assertEquals(70, $objet->prix_jour);
        $this->assertCount(2, $objet->photos);
    }

    // annonce avec $nb photos, puis données du formulaire de modification sans photo
    private function annonceAvecPhotos(Utilisateur $moi, int $nb): array
    {
        $this->actingAs($moi)->post('/Objets/ajouter', $this->donneesAnnonce($nb));
        $donnees = $this->donneesAnnonce(0);
        unset($donnees['photos']);

        return [Objet::latest('id')->first(), $donnees];
    }

    public function test_modifier_ajoute_une_photo_aux_anciennes(): void
    {
        Storage::fake('local');
        $moi = $this->creerUtilisateur('membre');
        [$objet, $donnees] = $this->annonceAvecPhotos($moi, 3);
        $anciens = $objet->photos->pluck('chemin');

        $donnees['photos'] = [UploadedFile::fake()->image('nouvelle.jpg')];
        $this->actingAs($moi)->post('/Objets/modifier/'.$objet->id, $donnees)->assertRedirect('/Objets/mesAnnonces');

        $photos = $objet->fresh()->photos;
        $this->assertCount(4, $photos);
        $this->assertEquals([1, 2, 3, 4], $photos->pluck('ordre')->all());
        foreach ($anciens as $chemin) {
            Storage::disk('local')->assertExists($chemin);
        }
    }

    public function test_modifier_retire_une_seule_photo(): void
    {
        Storage::fake('local');
        $moi = $this->creerUtilisateur('membre');
        [$objet, $donnees] = $this->annonceAvecPhotos($moi, 3);
        $retiree = $objet->photos->first();

        $donnees['photos_supprimees'] = [$retiree->id];
        $this->actingAs($moi)->post('/Objets/modifier/'.$objet->id, $donnees)->assertRedirect('/Objets/mesAnnonces');

        $this->assertCount(2, $objet->fresh()->photos);
        $this->assertDatabaseMissing('photo', ['id' => $retiree->id]);
        Storage::disk('local')->assertMissing($retiree->chemin);
    }

    public function test_modifier_plus_de_5_photos_refuse(): void
    {
        Storage::fake('local');
        $moi = $this->creerUtilisateur('membre');
        [$objet, $donnees] = $this->annonceAvecPhotos($moi, 4);

        $donnees['photos'] = [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')];
        $this->actingAs($moi)->post('/Objets/modifier/'.$objet->id, $donnees)->assertSessionHasErrors('photos');

        $this->assertCount(4, $objet->fresh()->photos);
    }

    public function test_modifier_retirer_toutes_les_photos_sans_en_ajouter_refuse(): void
    {
        Storage::fake('local');
        $moi = $this->creerUtilisateur('membre');
        [$objet, $donnees] = $this->annonceAvecPhotos($moi, 2);

        $donnees['photos_supprimees'] = $objet->photos->pluck('id')->all();
        $this->actingAs($moi)->post('/Objets/modifier/'.$objet->id, $donnees)->assertSessionHasErrors('photos');

        $this->assertCount(2, $objet->fresh()->photos);
    }

    public function test_modifier_ne_supprime_pas_la_photo_d_une_autre_annonce(): void
    {
        Storage::fake('local');
        $moi = $this->creerUtilisateur('membre');
        [$autreObjet] = $this->annonceAvecPhotos($this->creerUtilisateur('membre'), 1);
        [$objet, $donnees] = $this->annonceAvecPhotos($moi, 2);

        $donnees['photos_supprimees'] = [$autreObjet->photos->first()->id];
        $this->actingAs($moi)->post('/Objets/modifier/'.$objet->id, $donnees)->assertRedirect('/Objets/mesAnnonces');

        $this->assertCount(1, $autreObjet->fresh()->photos);
        $this->assertCount(2, $objet->fresh()->photos);
    }

    public function test_pas_modifier_l_annonce_d_un_autre(): void
    {
        Storage::fake('local');
        $moi = $this->creerUtilisateur('membre');
        $autre = $this->creerUtilisateur('membre');
        $this->actingAs($moi)->post('/Objets/ajouter', $this->donneesAnnonce(1));
        $objet = Objet::first();

        $this->actingAs($autre)->get('/Objets/modifier/'.$objet->id)->assertForbidden();
        $this->actingAs($autre)->post('/Objets/modifier/'.$objet->id, $this->donneesAnnonce(1))->assertForbidden();
        $this->assertSame('Guitare acoustique Yamaha', $objet->fresh()->titre);
    }

    public function test_photo_s_affiche_sans_etre_abimee(): void
    {
        Storage::fake('local');
        $moi = $this->creerUtilisateur('membre');
        $this->actingAs($moi)->post('/Objets/ajouter', $this->donneesAnnonce(1));
        $photo = Objet::first()->photos->first();

        $reponse = $this->get('/Photos/'.$photo->id);

        $reponse->assertOk();
        $this->assertSame(Storage::disk('local')->get($photo->chemin), $reponse->streamedContent());
    }

    // --- Annonce retirée / archivée ---

    public function test_annonce_retiree_ne_se_modifie_plus(): void
    {
        Storage::fake('local');
        $moi = $this->creerUtilisateur('membre');
        $objet = Objet::factory()->create(['id_partenaire' => $moi->id, 'statut' => 'retiree']);

        $this->actingAs($moi)->get('/Objets/modifier/'.$objet->id)->assertForbidden();
        $this->actingAs($moi)->post('/Objets/modifier/'.$objet->id, $this->donneesAnnonce(1))->assertForbidden();
        $this->assertSame('Guitare acoustique', $objet->fresh()->titre);
    }

    public function test_republier_une_annonce_archivee_la_remet_dans_la_recherche(): void
    {
        $moi = $this->creerUtilisateur('membre');
        $objet = Objet::factory()->create(['id_partenaire' => $moi->id, 'statut' => 'archivee']);
        $recherche = '/Recherche/filtrer?'.http_build_query([
            'ville' => 'Tétouan',
            'debut' => now()->addDays(10)->toDateString(),
            'fin' => now()->addDays(12)->toDateString(),
        ]);

        $this->getJson($recherche)->assertJsonCount(0, 'objets');

        $this->actingAs($moi)->get('/Objets/mesAnnonces?onglet=archivees')->assertSee('Republier');
        $this->actingAs($moi)->post('/Objets/republier/'.$objet->id)
            ->assertRedirect('/Objets/mesAnnonces')
            ->assertSessionHas('succes');

        $this->assertSame('active', $objet->fresh()->statut);
        $this->getJson($recherche)->assertJsonCount(1, 'objets');
    }

    public function test_republier_l_annonce_d_un_autre_ou_une_retiree_est_refuse(): void
    {
        $moi = $this->creerUtilisateur('membre');
        $autre = $this->creerUtilisateur('membre');
        $archivee = Objet::factory()->create(['id_partenaire' => $autre->id, 'statut' => 'archivee']);
        $retiree = Objet::factory()->create(['id_partenaire' => $moi->id, 'statut' => 'retiree']);

        $this->actingAs($moi)->post('/Objets/republier/'.$archivee->id)->assertForbidden();
        $this->assertSame('archivee', $archivee->fresh()->statut);

        $this->actingAs($moi)->post('/Objets/republier/'.$retiree->id)->assertSessionHas('erreur');
        $this->assertSame('retiree', $retiree->fresh()->statut);

        // pas de bouton Republier pour une annonce retirée
        $this->actingAs($moi)->get('/Objets/mesAnnonces?onglet=archivees')
            ->assertSee('Retirée par l\'administration', false)
            ->assertDontSee('Republier');
    }

    // la note d'une annonce = moyenne des notes « état » des avis publiés des clients
    public function test_mes_annonces_affiche_la_note_moyenne_des_avis_publies(): void
    {
        $moi = $this->creerUtilisateur('membre');
        $objet = Objet::factory()->create(['id_partenaire' => $moi->id]);

        // 4 et 5 comptent ; l'avis non publié (1) et l'avis du propriétaire ne comptent pas
        foreach ([[4, true], [5, true], [1, false]] as [$note, $publie]) {
            $client = $this->creerUtilisateur('membre');
            $reservation = Reservation::create([
                'id_objet' => $objet->id,
                'id_client' => $client->id,
                'date_debut' => today()->subDays(10),
                'date_fin' => today()->subDays(8),
                'prix_total' => 100,
            ]);
            $reservation->statut = 'terminee';
            $reservation->save();

            Avis::create([
                'id_reservation' => $reservation->id,
                'id_auteur' => $client->id,
                'type' => 'client_vers_partenaire',
                'note_etat' => $note,
                'note_sympathie' => $note,
                'publie' => $publie,
            ]);
            Avis::create([
                'id_reservation' => $reservation->id,
                'id_auteur' => $moi->id,
                'type' => 'partenaire_vers_client',
                'note_sympathie' => 1,
                'publie' => true,
            ]);
        }

        $this->actingAs($moi)->get('/Objets/mesAnnonces')
            ->assertOk()
            ->assertSee('<span class="etoile">★</span> 4,5', false);
    }
}
