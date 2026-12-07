<?php

namespace Tests\Feature;

use App\Models\Categorie;
use App\Models\Objet;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CompteUniqueTest extends TestCase
{
    use RefreshDatabase;

    // Un même compte s'inscrit sans choisir de rôle, publie une annonce puis réserve celle d'un autre.
    public function test_un_meme_compte_publie_et_reserve(): void
    {
        Mail::fake();
        Storage::fake('local');

        $this->post('/Utilisateurs/inscription', [
            'surnom' => 'chaimaa', 'prenom' => 'Chaimaa', 'nom' => 'El Amrani',
            'email' => 'chaimaa@test.ma', 'ville' => 'Tétouan',
            'telephone' => '0612345678', 'adresse' => '12, rue Mohammed V',
            'mot_de_passe' => 'motdepasse123', 'mot_de_passe_confirmation' => 'motdepasse123',
        ])->assertRedirect('/');

        $moi = Utilisateur::where('email', 'chaimaa@test.ma')->first();
        $this->assertSame('membre', $moi->role);

        // 1. elle publie une annonce
        $this->actingAs($moi)->post('/Objets/ajouter', [
            'titre' => 'Violon 4/4', 'id_categorie' => Categorie::firstOrCreate(['nom' => 'Cordes'])->id,
            'etat' => 'bon', 'prix_jour' => 40, 'caution' => 200, 'description' => 'Violon avec archet.',
            'photos' => [UploadedFile::fake()->image('violon.jpg')],
            'date_debut_dispo' => today()->format('Y-m-d'),
            'date_fin_dispo' => today()->addMonth()->format('Y-m-d'),
            'ville' => 'Tétouan',
        ])->assertRedirect('/Objets/mesAnnonces');

        // 2. elle réserve l'annonce d'un autre membre
        $autre = Objet::factory()->create(['titre' => 'Piano numérique']);
        $this->actingAs($moi)->post('/Reservations/reserver/'.$autre->id, [
            'debut' => today()->addDays(5)->toDateString(),
            'fin' => today()->addDays(7)->toDateString(),
        ])->assertRedirect('/Reservations/mesReservations');

        // 3. ses deux espaces sont accessibles avec le même compte
        $this->actingAs($moi)->get('/Objets/mesAnnonces')->assertOk()->assertSee('Violon 4/4');
        $this->actingAs($moi)->get('/Reservations/mesReservations')->assertOk()->assertSee('Piano numérique');
        $this->actingAs($moi)->get('/Reservations/demandes')->assertOk();
    }

    // Le propriétaire reçoit la demande et peut l'accepter, même s'il loue aussi chez les autres.
    public function test_le_proprietaire_accepte_une_demande_d_un_autre_membre(): void
    {
        Mail::fake();
        $objet = Objet::factory()->create();
        $locataire = Objet::factory()->create()->partenaire; // il a lui aussi une annonce

        $this->actingAs($locataire)->post('/Reservations/reserver/'.$objet->id, [
            'debut' => today()->addDays(3)->toDateString(),
            'fin' => today()->addDays(4)->toDateString(),
        ]);
        $reservation = $locataire->reservations()->first();

        // le locataire ne peut pas accepter sa propre demande
        $this->actingAs($locataire)->post('/Reservations/accepter/'.$reservation->id)->assertForbidden();

        $this->actingAs($objet->partenaire)->post('/Reservations/accepter/'.$reservation->id)->assertRedirect();
        $this->assertSame('confirmee', $reservation->fresh()->statut);
    }

    // Un compte désactivé ne peut ni publier ni réserver.
    public function test_compte_desactive_ne_publie_ni_ne_reserve(): void
    {
        $objet = Objet::factory()->create();
        $inactif = Utilisateur::factory()->create(['actif' => false]);

        $this->actingAs($inactif)->get('/Objets/ajouter')->assertForbidden();
        $this->actingAs($inactif)->get('/Reservations/reserver/'.$objet->id)->assertForbidden();
    }
}
