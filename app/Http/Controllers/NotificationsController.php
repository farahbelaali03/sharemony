<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\Request;

// Centre de notifications (EF-21, maquette 21).
class NotificationsController extends Controller
{
    public function index(Request $request)
    {
        $nonLues = $request->query('filtre') === 'non-lues';

        $notifications = $request->user()->notifications()
            ->when($nonLues, fn ($requete) => $requete->where('lue', false))
            ->orderByDesc('date_creation')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $nbNonLues = $request->user()->notifications()->where('lue', false)->count();

        // Id de la notification la plus récente : notifications.js recharge la liste s'il change.
        $dernierId = (int) $request->user()->notifications()->max('id');

        return view('notifications.index', compact('notifications', 'nonLues', 'nbNonLues', 'dernierId'));
    }

    // Appel AJAX toutes les 20 s (public/js/notifications.js) : nombre de non lues pour la cloche.
    public function nonLues(Request $request)
    {
        return response()->json([
            'nbNonLues' => $request->user()->notifications()->where('lue', false)->count(),
            'dernierId' => (int) $request->user()->notifications()->max('id'),
        ]);
    }

    // Marque la notification comme lue puis ouvre son lien.
    public function lire(Request $request, Notification $notification)
    {
        abort_unless((int) $notification->id_utilisateur === (int) $request->user()->id, 403); // RG-13

        $notification->lue = true;
        $notification->save();

        // Lien interne uniquement (pas de redirection vers un autre site).
        $lien = $notification->lien;
        if (! is_string($lien) || ! str_starts_with($lien, '/') || str_starts_with($lien, '//')) {
            return redirect()->route('notifications.index');
        }

        return redirect($lien);
    }

    public function toutLire(Request $request)
    {
        $request->user()->notifications()->where('lue', false)->update(['lue' => true]);

        return back()->with('succes', 'Toutes les notifications sont marquées comme lues.');
    }
}
