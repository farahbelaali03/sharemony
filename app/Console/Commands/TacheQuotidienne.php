<?php

namespace App\Console\Commands;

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

    protected $description = 'Termine les locations échues, refuse les demandes expirées et arrête les premiums finis';

    public function handle(Agent $agent): int
    {
        $this->info('Locations terminées : '.$this->terminerLocations($agent));
        $this->info('Demandes expirées refusées : '.$this->refuserDemandesExpirees($agent));
        $this->info('Premiums terminés : '.$this->terminerPremiums($agent));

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
                '/Reservations/mesReservations');
            $agent->notifier($reservation->objet->partenaire,
                'Location terminée : « '.$titre.' ». Donnez votre avis sur le client.',
                '/Reservations/demandes');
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
}
