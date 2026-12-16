<?php

namespace Database\Seeders;

use App\Models\Message;
use App\Models\Notification;
use App\Models\Reservation;
use App\Models\Utilisateur;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class NotificationSeeder extends Seeder
{
    /**
     * Notifications de démonstration (EF-21), tirées des réservations et des messages déjà créés,
     * avec les mêmes textes que l'Agent : certaines lues, d'autres non (pastille de la cloche).
     */
    public function run(): void
    {
        // Base déjà remplie : on ne recrée pas les notifications.
        if (Notification::exists()) {
            return;
        }

        $this->depuisReservations();
        $this->depuisMessages();
    }

    // Demandes, décisions et avis publiés, comme Agent::notifierDemande(), notifierDecision() et AvisController.
    private function depuisReservations(): void
    {
        $reservations = Reservation::with('objet.partenaire', 'client', 'avis')->orderBy('id')->get();

        foreach ($reservations as $reservation) {
            $objet = $reservation->objet;
            $titre = $objet->titre;
            $proprietaire = $objet->partenaire;
            $client = $reservation->client;

            if ($reservation->statut === 'terminee') {
                // Seulement si les deux avis sont publiés (la location sans avis attend la relance de la tâche quotidienne).
                if ($reservation->avis->where('publie', true)->count() === 2) {
                    $jour = $reservation->date_fin->copy()->addDay()->setTime(10, 0);
                    foreach ([$client, $proprietaire] as $personne) {
                        $this->ajouter($personne, 'Avis publiés : votre location de « '.$titre.' »',
                            '/Annonces/'.$objet->id, true, $jour);
                    }
                }

                continue;
            }

            // Demande reçue par le propriétaire : pas encore lue si elle attend une réponse.
            $enAttente = $reservation->statut === 'en_attente';
            $this->ajouter($proprietaire,
                'Nouvelle demande : '.$titre.', du '.$reservation->date_debut->format('d/m').' au '.$reservation->date_fin->format('d/m'),
                '/Reservations/demandes', ! $enAttente, now()->subDays($enAttente ? 1 : 4));

            // Décision prévenue au client.
            if (in_array($reservation->statut, ['confirmee', 'refusee'])) {
                $decision = $reservation->statut === 'confirmee' ? 'acceptée' : 'refusée';
                $this->ajouter($client, 'Votre demande pour « '.$titre.' » est '.$decision.'.',
                    '/Reservations/mesReservations', true, now()->subDays(3));
            }
        }
    }

    // Une notification par message, comme Agent::notifierMessage() ; lue si le message est lu.
    private function depuisMessages(): void
    {
        $messages = Message::with('expediteur')->orderBy('id')->get();

        foreach ($messages as $message) {
            $this->ajouter(
                Utilisateur::findOrFail($message->id_destinataire),
                'Nouveau message : '.$message->expediteur->surnom.' : « '.Str::limit($message->contenu, 80).' »',
                '/Messages/'.$message->id_objet.'/'.$message->id_expediteur,
                $message->lu,
                $message->date_envoi,
            );
        }
    }

    private function ajouter(Utilisateur $destinataire, string $texte, string $lien, bool $lue, Carbon $date): void
    {
        $notification = new Notification([
            'id_utilisateur' => $destinataire->id,
            'message' => mb_substr($texte, 0, 255),
            'lien' => $lien,
        ]);
        // lue et date_creation ne sont pas modifiables en masse.
        $notification->lue = $lue;
        $notification->date_creation = $date;
        $notification->save();
    }
}
