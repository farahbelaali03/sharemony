<?php

namespace Database\Seeders;

use App\Models\Message;
use App\Models\Objet;
use App\Models\Reservation;
use App\Models\Utilisateur;
use Illuminate\Database\Seeder;

class MessageSeeder extends Seeder
{
    /**
     * Conversations de démonstration (EF-20) : des questions et réponses sur des annonces existantes.
     * Le dernier message de deux conversations n'est pas encore lu, pour montrer la pastille et la notification.
     */
    public function run(): void
    {
        // Base déjà remplie : on ne recrée pas les messages.
        if (Message::exists()) {
            return;
        }

        $membre = fn (string $email) => Utilisateur::where('email', $email)->firstOrFail();

        $farah = $membre('farah@sharemony.test');
        $souraya = $membre('souraya@sharemony.test');
        $chaimaa = $membre('chaimaa@sharemony.test');
        $amal = $membre('amal@sharemony.test');
        $hiba = $membre('hiba@sharemony.test');

        // Les annonces des réservations de ReservationSeeder (demande de Chaimaa, location confirmée d'Amal).
        $annonceDemandee = Reservation::where('id_client', $chaimaa->id)->where('statut', 'en_attente')->firstOrFail()->objet;
        $annonceConfirmee = Reservation::where('id_client', $amal->id)->where('statut', 'confirmee')->firstOrFail()->objet;
        $guitareFolk = Objet::where('id_partenaire', $souraya->id)->where('titre', 'Guitare folk')->first();

        // 1. Chaimaa pose des questions avant sa location ; la dernière réponse de Farah n'est pas lue.
        $this->conversation($annonceDemandee, [
            [$chaimaa, $farah, 'Bonjour Farah, l\'instrument est-il bien accordé ? C\'est pour un petit concert à l\'école.', 30],
            [$farah, $chaimaa, 'Bonjour Chaimaa, oui, je l\'accorde avant chaque location et les cordes sont récentes.', 28],
            [$chaimaa, $farah, 'Super ! L\'étui et l\'archet sont fournis ?', 26],
            [$farah, $chaimaa, 'Oui, l\'étui rigide, l\'archet et la colophane sont fournis. À bientôt !', 2, false],
        ]);

        // 2. Amal organise la remise de l'instrument ; tout est lu.
        $this->conversation($annonceConfirmee, [
            [$amal, $farah, 'Bonjour, merci d\'avoir accepté ! Je peux passer le récupérer à quelle heure ?', 48],
            [$farah, $amal, 'Avec plaisir ! Je suis disponible à partir de 18 h, à l\'adresse indiquée sur l\'annonce.', 46],
            [$amal, $farah, 'Parfait, je viendrai vers 18 h 30. Merci !', 45],
        ]);

        // 3. Hiba demande des renseignements sur une annonce, sans réservation ; Souraya n'a pas encore lu.
        if ($guitareFolk !== null) {
            $this->conversation($guitareFolk, [
                [$hiba, $souraya, 'Bonjour Souraya, la guitare folk convient-elle à une débutante ?', 6],
                [$souraya, $hiba, 'Bonjour Hiba, oui, elle est très confortable à jouer. Je peux vous montrer les premiers accords.', 5],
                [$hiba, $souraya, 'Merci beaucoup ! Est-elle disponible le week-end prochain ?', 1, false],
            ]);
        }
    }

    /**
     * Enregistre une conversation dans l'ordre.
     * Chaque ligne : expéditeur, destinataire, texte, il y a combien d'heures, lu (oui par défaut).
     */
    private function conversation(Objet $objet, array $lignes): void
    {
        foreach ($lignes as $ligne) {
            [$expediteur, $destinataire, $contenu, $heures] = $ligne;

            $message = new Message([
                'id_objet' => $objet->id,
                'id_expediteur' => $expediteur->id,
                'id_destinataire' => $destinataire->id,
                'contenu' => $contenu,
            ]);
            // lu et date_envoi ne sont pas modifiables en masse.
            $message->lu = $ligne[4] ?? true;
            $message->date_envoi = now()->subHours($heures);
            $message->save();
        }
    }
}
