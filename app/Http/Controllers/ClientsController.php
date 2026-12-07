<?php

namespace App\Http\Controllers;

use App\Models\Avis;
use App\Models\Utilisateur;
use Illuminate\Support\Facades\DB;

class ClientsController extends Controller
{
    /**
     * Fiche client vue par un membre qui loue ses objets (EF-11, RG-06) :
     * surnom, note, nombre d'avis, nombre d'objets loués. Nom, téléphone et adresse restent cachés.
     */
    public function fiche(Utilisateur $utilisateur)
    {
        abort_unless($utilisateur->estMembre(), 404);

        // seulement un membre qui a reçu une demande de ce client (RG-06)
        $aUneDemande = DB::table('reservation')
            ->join('objet', 'objet.id', '=', 'reservation.id_objet')
            ->where('reservation.id_client', $utilisateur->id)
            ->where('objet.id_partenaire', auth()->id())
            ->exists();
        abort_unless($aUneDemande, 403);

        // Avis publiés reçus par ce client (donnés par des partenaires) : RG-09, RG-10.
        $avisRecus = Avis::query()
            ->where('publie', true)
            ->where('type', 'partenaire_vers_client')
            ->whereHas('reservation', fn ($requete) => $requete->where('id_client', $utilisateur->id));

        $nombreAvis = (clone $avisRecus)->count();
        $note = $nombreAvis > 0 ? (float) (clone $avisRecus)->avg('note_sympathie') : null;

        $objetsLoues = DB::table('reservation')
            ->where('id_client', $utilisateur->id)
            ->where('statut', 'terminee')
            ->count();

        $avis = (clone $avisRecus)->with('auteur')->latest('date_avis')->limit(10)->get();

        return view('clients.fiche', [
            'client' => $utilisateur,
            'note' => $note,
            'nombreAvis' => $nombreAvis,
            'objetsLoues' => $objetsLoues,
            'avis' => $avis,
        ]);
    }
}
