<?php

namespace Tests\Unit;

use App\Models\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// Titre et détail d'une notification : convention « Titre : détail » (sans base de données).
class NotificationTest extends TestCase
{
    private function notification(string $message): Notification
    {
        return (new Notification)->forceFill(['message' => $message]);
    }

    public function test_le_message_est_coupe_au_premier_separateur(): void
    {
        $notification = $this->notification('Nouvelle demande : Guitare, du 10/12 au 12/12');

        $this->assertSame('Nouvelle demande', $notification->titre());
        $this->assertSame('Guitare, du 10/12 au 12/12', $notification->detail());
    }

    public function test_un_message_sans_separateur_est_tout_entier_le_titre(): void
    {
        $notification = $this->notification('Votre demande pour « Piano » est acceptée.');

        $this->assertSame('Votre demande pour « Piano » est acceptée.', $notification->titre());
        $this->assertSame('', $notification->detail());
    }

    // Un titre d'annonce peut contenir « : » : il ne doit pas être pris pour le séparateur.
    #[DataProvider('messagesAvecDeuxPointsDansLeTitre')]
    public function test_un_titre_d_annonce_avec_deux_points_n_est_pas_coupe(string $message): void
    {
        $notification = $this->notification($message);

        $this->assertSame($message, $notification->titre());
        $this->assertSame('', $notification->detail());
    }

    public static function messagesAvecDeuxPointsDansLeTitre(): array
    {
        return [
            'demande acceptée' => ['Votre demande pour « Guitare : Fender » est acceptée.'],
            'annulation' => ['Le client a annulé sa réservation de « Oud : ancien ».'],
        ];
    }

    public function test_le_separateur_apres_le_titre_reste_le_bon_meme_si_l_annonce_contient_des_deux_points(): void
    {
        $notification = $this->notification('Nouveau message : Chaimaa : « Bonjour : merci »');

        $this->assertSame('Nouveau message', $notification->titre());
        $this->assertSame('Chaimaa : « Bonjour : merci »', $notification->detail());
    }
}
