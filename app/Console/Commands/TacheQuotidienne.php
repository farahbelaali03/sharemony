<?php

namespace App\Console\Commands;

use App\Models\Avis;
use App\Models\Premium;
use App\Models\Reservation;
use App\Services\Agent;
use Illuminate\Console\Command;

/**
 * EF-25 : tâche lancée chaque nuit par le planificateur (routes/console.php).
 * En local on la lance à la main : php artisan sharemony:quotidienne
 */
class TacheQuotidienne extends Command
{
    protected $signature = 'sharemony:quotidienne';

    protected $description = 'Termine les locations échues, refuse les demandes expirées, arrête les premiums finis et publie les avis en attente';

    public function handle(Agent $agent): int
    {
        $this->info('Locations terminées : '.$this->terminerLocations($agent));
        $this->info('Demandes expirées refusées : '.$this->refuserDemandesExpirees($agent));
        $this->info('Premiums terminés : '.$this->terminerPremiums($agent));
        $this->info('Avis publiés : '.$this->publierAvisEnAttente($agent));

        return self::SUCCESS;
    }

    // 1. réservations confirmées dont la date de fin est passée -> terminee
    private function terminerLocations(Agent $agent): int
    {
        $reservations = Reservation::with('objet.partenaire', 'client')
            ->where('statut', 'confirmee')
            ->whereDate('date_fin', '<', today())
            ->get();

        foreach ($reservations as $reservation) {
            $reservation->statut = 'terminee';
            $reservation->save();

            $titre = $reservation->objet->titre;
            $agent->notifier($reservation->client,
                'Location terminée : « '.$titre.' ». Donnez votre avis sur l\'objet et le propriétaire.',
                '/Avis/evaluer/'.$reservation->id);
            $agent->notifier($reservation->objet->partenaire,
                'Location terminée : « '.$titre.' ». Donnez votre avis sur le client.',
                '/Avis/evaluer/'.$reservation->id);
        }

        return $reservations->count();
    }

    // 2. demandes jamais acceptées alors que la location aurait dû commencer -> refusee
    // (le jour même, le propriétaire peut encore accepter)
    private function refuserDemandesExpirees(Agent $agent): int
    {
        $demandes = Reservation::with('objet', 'client')
            ->where('statut', 'en_attente')
            ->whereDate('date_debut', '<', today())
            ->get();

        foreach ($demandes as $demande) {
            $demande->statut = 'refusee';
            $demande->save();

            $agent->notifier($demande->client,
                'Demande expirée : « '.$demande->objet->titre.' », le propriétaire n\'a pas répondu à temps.',
                '/Reservations/mesReservations');
        }

        return $demandes->count();
    }

    // 3. options premium dont la date de fin est passée -> actif = 0 (EF-08)
    private function terminerPremiums(Agent $agent): int
    {
        $premiums = Premium::with('objet.partenaire')
            ->where('actif', true)
            ->whereDate('date_fin', '<', today())
            ->get();

        foreach ($premiums as $premium) {
            $premium->actif = false;
            $premium->save();

            $agent->notifier($premium->objet->partenaire,
                'Premium terminé : « '.$premium->objet->titre.' ». Vous pouvez le prolonger.',
                '/Objets/premium/'.$premium->id_objet);
        }

        return $premiums->count();
    }

    // 4. avis toujours en attente une semaine après la fin de la location -> publie = 1 (RG-09)
    // (l'autre personne n'a pas répondu à temps, l'avis reçu est quand même publié)
    private function publierAvisEnAttente(Agent $agent): int
    {
        $avis = Avis::with('reservation.objet', 'auteur')
            ->where('publie', false)
            ->get()
            ->filter(fn ($un) => today()->gte(Avis::dateLimite($un->reservation)));

        foreach ($avis as $un) {
            $un->publie = true;
            $un->save();

            $agent->notifier($un->auteur,
                'Avis publié : « '.$un->reservation->objet->titre.' ». Votre avis est maintenant visible.',
                '/Annonces/'.$un->reservation->id_objet);
        }

        return $avis->count();
    }
}
