<?php

namespace Database\Seeders;

use App\Models\Avis;
use App\Models\Objet;
use App\Models\Reservation;
use App\Models\Utilisateur;
use Illuminate\Database\Seeder;

class ReservationSeeder extends Seeder
{
    /**
     * Réservations et avis de démonstration (section 7.4) : chaque statut est représenté,
     * et des avis publiés donnent des notes aux objets, aux propriétaires et aux clients.
     */
    public function run(): void
    {
        // Base déjà remplie : on ne recrée pas les réservations.
        if (Reservation::exists()) {
            return;
        }

        $membre = fn (string $email) => Utilisateur::where('email', $email)->firstOrFail();
        $annonces = fn (Utilisateur $proprietaire) => Objet::where('id_partenaire', $proprietaire->id)
            ->where('statut', 'active')->orderBy('id')->get();

        $farah = $membre('farah@sharemony.test');
        $souraya = $membre('souraya@sharemony.test');
        $studio = $membre('studio@sharemony.test');
        $chaimaa = $membre('chaimaa@sharemony.test');
        $amal = $membre('amal@sharemony.test');
        $hiba = $membre('hiba@sharemony.test');

        [$annonceA, $annonceB] = [$annonces($farah)[0], $annonces($farah)[1]];
        $annonceSouraya = $annonces($souraya)[0];
        $annonceStudio = $annonces($studio)[0];

        // client, annonce, début et fin (en jours à partir d'aujourd'hui), statut
        $liste = [
            [$souraya, $annonceA, -20, -18, 'terminee'],
            [$hiba, $annonceB, -12, -10, 'terminee'],
            [$farah, $annonceStudio, -8, -7, 'terminee'],
            [$amal, $annonceB, 10, 12, 'confirmee'],
            [$chaimaa, $annonceA, 5, 7, 'en_attente'],
            [$farah, $annonceSouraya, 3, 4, 'en_attente'],
            [$studio, $annonceA, 14, 15, 'refusee'],
            // location terminée il y a 3 jours, encore sans avis : formulaire d'évaluation (EF-22)
            // et première relance « Donnez votre avis » à la prochaine tâche quotidienne (EF-25, J+3)
            [$chaimaa, $annonceSouraya, -5, -3, 'terminee', false],
        ];

        foreach ($liste as $ligne) {
            [$client, $objet, $debut, $fin, $statut] = $ligne;
            $avecAvis = $ligne[5] ?? true;
            $reservation = new Reservation([
                'id_objet' => $objet->id,
                'id_client' => $client->id,
                'date_debut' => today()->addDays($debut),
                'date_fin' => today()->addDays($fin),
                'prix_total' => Reservation::calculerPrix($objet, $fin - $debut + 1, false),
                'livraison' => false,
            ]);
            // Le statut n'est pas modifiable en masse (S-10).
            $reservation->statut = $statut;
            $reservation->save();

            if ($statut === 'terminee' && $avecAvis) {
                $this->ajouterAvis($reservation, $client, $objet->id_partenaire);
            }
        }
    }

    // Les deux avis d'une location terminée, publiés (RG-08, RG-09).
    private function ajouterAvis(Reservation $reservation, Utilisateur $client, int $idProprietaire): void
    {
        $avisClient = Avis::create([
            'id_reservation' => $reservation->id,
            'id_auteur' => $client->id,
            'type' => 'client_vers_partenaire',
            'note_etat' => 5,
            'note_sympathie' => 5,
            'commentaire' => 'Instrument bien réglé et propriétaire très arrangeant.',
            'publie' => true,
        ]);

        // notes par critère de la famille de l'instrument, pour que la fiche annonce affiche des moyennes
        foreach ($reservation->objet->categorie->criteres as $position => $critere) {
            $avisClient->notesCriteres()->create(['id_critere' => $critere->id, 'note' => 5 - ($position % 2)]);
        }

        Avis::create([
            'id_reservation' => $reservation->id,
            'id_auteur' => $idProprietaire,
            'type' => 'partenaire_vers_client',
            'note_etat' => null,
            'note_sympathie' => 4,
            'commentaire' => 'Instrument rendu à l\'heure et en bon état.',
            'publie' => true,
        ]);
    }
}
