<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\Objet;
use App\Models\Utilisateur;
use App\Services\Agent;
use Illuminate\Http\Request;

// Messagerie au sujet d'une annonce, entre le propriétaire et un autre membre (EF-20, maquette 17).
class MessagesController extends Controller
{
    public function index(Request $request)
    {
        return view('messages.index', [
            'conversations' => $this->conversations($request->user()),
            'objet' => null,
            'autre' => null,
            'messages' => collect(),
            'peutEcrire' => false,
        ]);
    }

    public function conversation(Request $request, Objet $objet, Utilisateur $utilisateur)
    {
        $moi = $request->user();
        $this->verifierAcces($moi, $objet, $utilisateur);

        $messages = Message::conversation($objet->id, $moi->id, $utilisateur->id)
            ->orderBy('date_envoi')->orderBy('id')->get();

        // Les messages reçus dans cette conversation sont maintenant lus.
        Message::conversation($objet->id, $moi->id, $utilisateur->id)
            ->where('id_destinataire', $moi->id)->where('lu', false)
            ->update(['lu' => true]);

        // Et la notification « Nouveau message » qui mène à cette conversation aussi.
        $moi->notifications()->where('lien', '/Messages/'.$objet->id.'/'.$utilisateur->id)
            ->where('lue', false)->update(['lue' => true]);

        $objet->load('photos');

        return view('messages.index', [
            'conversations' => $this->conversations($moi),
            'objet' => $objet,
            'autre' => $utilisateur,
            'messages' => $messages,
            'peutEcrire' => $this->peutEcrire($objet, $messages->isNotEmpty()),
        ]);
    }

    // Appel AJAX toutes les 5 s (public/js/messages.js) : messages arrivés après le dernier affiché.
    public function nouveaux(Request $request, Objet $objet, Utilisateur $utilisateur)
    {
        $moi = $request->user();
        $this->verifierAcces($moi, $objet, $utilisateur);

        $messages = Message::conversation($objet->id, $moi->id, $utilisateur->id)
            ->where('id', '>', (int) $request->query('apres', 0))
            ->orderBy('id')->get();

        // La conversation est ouverte : les messages reçus et leur notification sont lus.
        if ($messages->isNotEmpty()) {
            Message::whereIn('id', $messages->pluck('id'))
                ->where('id_destinataire', $moi->id)->update(['lu' => true]);
            $moi->notifications()->where('lien', '/Messages/'.$objet->id.'/'.$utilisateur->id)
                ->where('lue', false)->update(['lue' => true]);
        }

        // Texte brut : le script l'insère avec textContent, donc rien n'est interprété comme du HTML.
        return response()->json([
            'messages' => $messages->map(fn ($m) => [
                'id' => $m->id,
                'contenu' => $m->contenu,
                'heure' => $m->date_envoi->format('H:i'),
                'jour' => $m->date_envoi->toDateString(),
                'deMoi' => (int) $m->id_expediteur === (int) $moi->id,
            ])->values(),
        ]);
    }

    public function envoyer(Request $request, Objet $objet, Utilisateur $utilisateur, Agent $agent)
    {
        $moi = $request->user();
        $this->verifierAcces($moi, $objet, $utilisateur);

        $existe = Message::conversation($objet->id, $moi->id, $utilisateur->id)->exists();
        abort_unless($this->peutEcrire($objet, $existe), 403);

        $donnees = $request->validate(
            ['contenu' => ['required', 'string', 'max:2000']],
            [
                'contenu.required' => 'Écrivez un message avant de l’envoyer.',
                'contenu.max' => 'Le message ne doit pas dépasser 2000 caractères.',
            ]
        );

        $message = Message::create([
            'id_objet' => $objet->id,
            'id_expediteur' => $moi->id,
            'id_destinataire' => $utilisateur->id,
            'contenu' => trim($donnees['contenu']),
        ]);

        $agent->notifierMessage($message);

        return redirect('/Messages/'.$objet->id.'/'.$utilisateur->id);
    }

    /**
     * Une conversation réunit le propriétaire de l'annonce et un autre membre actif.
     * Toute autre combinaison (soi-même, deux non-propriétaires, admin) est refusée (RG-13).
     */
    private function verifierAcces(Utilisateur $moi, Objet $objet, Utilisateur $autre): void
    {
        abort_if((int) $moi->id === (int) $autre->id, 403);
        abort_unless($moi->possede($objet) || $autre->possede($objet), 403);
        abort_unless($autre->actif && $autre->estMembre(), 404);
    }

    // On commence une conversation seulement sur une annonce active ; une conversation déjà commencée continue.
    private function peutEcrire(Objet $objet, bool $conversationExiste): bool
    {
        return $objet->statut === 'active' || $conversationExiste;
    }

    // Liste des conversations : dernier message et nombre de non lus, les plus récentes d'abord.
    private function conversations(Utilisateur $moi)
    {
        $id = (int) $moi->id;

        $lignes = Message::query()
            ->where(fn ($q) => $q->where('id_expediteur', $id)->orWhere('id_destinataire', $id))
            ->select('id_objet')
            ->selectRaw('case when id_expediteur = ? then id_destinataire else id_expediteur end as id_autre', [$id])
            ->selectRaw('max(id) as id_dernier')
            ->selectRaw('sum(case when id_destinataire = ? and lu = 0 then 1 else 0 end) as non_lus', [$id])
            ->groupBy('id_objet', 'id_autre')
            ->orderByDesc('id_dernier')
            ->limit(50)
            ->get();

        $derniers = Message::with(['objet.photos'])->whereIn('id', $lignes->pluck('id_dernier'))->get()->keyBy('id');
        // Un compte désactivé n'est plus proposé : sa conversation s'ouvrirait sur une erreur 404.
        // Elle réapparaît si le compte est réactivé.
        $personnes = Utilisateur::whereIn('id', $lignes->pluck('id_autre'))->where('actif', true)->get()->keyBy('id');

        return $lignes->filter(fn ($ligne) => $personnes->has($ligne->id_autre))->map(fn ($ligne) => (object) [
            'objet' => $derniers[$ligne->id_dernier]->objet,
            'autre' => $personnes[$ligne->id_autre],
            'dernier' => $derniers[$ligne->id_dernier],
            'nonLus' => (int) $ligne->non_lus,
        ]);
    }
}
