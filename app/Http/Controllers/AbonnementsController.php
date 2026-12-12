<?php

namespace App\Http\Controllers;

use App\Http\Requests\AbonnementRequest;
use App\Models\Abonnement;
use App\Models\Categorie;
use App\Models\Objet;
use Illuminate\Http\Request;

// Abonnements aux alertes (EF-19, maquette 22) : la notification des abonnés est faite par l'Agent (EF-23).
class AbonnementsController extends Controller
{
    public function index(Request $request)
    {
        $abonnements = Abonnement::de($request->user())
            ->with('categorie')
            ->orderByDesc('date_creation')
            ->orderByDesc('id')
            ->get();

        $categories = Categorie::orderBy('nom')->get();

        // villes déjà présentes dans les annonces, proposées pendant la saisie
        $villes = Objet::visibles()->distinct()->orderBy('objet.ville')->pluck('objet.ville');

        return view('abonnements.index', compact('abonnements', 'categories', 'villes'));
    }

    public function ajouter(AbonnementRequest $request)
    {
        $idCategorie = $request->validated('id_categorie');
        $ville = $request->validated('ville');

        $existe = Abonnement::de($request->user())
            ->get()
            ->contains(fn (Abonnement $abonnement) => (int) $abonnement->id_categorie === (int) $idCategorie
                && Abonnement::normaliser($abonnement->ville) === Abonnement::normaliser($ville));

        if ($existe) {
            return back()->withInput()->withErrors(['id_categorie' => 'Vous avez déjà cette alerte.']);
        }

        $abonnement = Abonnement::create([
            'id_utilisateur' => $request->user()->id,
            'id_categorie' => $idCategorie,
            'ville' => $ville,
        ]);

        return redirect()->route('abonnements.index')
            ->with('succes', 'Alerte créée : '.$abonnement->load('categorie')->libelle().'.');
    }

    public function supprimer(Request $request, Abonnement $abonnement)
    {
        abort_unless((int) $abonnement->id_utilisateur === (int) $request->user()->id, 403); // RG-13

        $libelle = $abonnement->load('categorie')->libelle();
        $abonnement->delete();

        return redirect()->route('abonnements.index')
            ->with('succes', 'Vous êtes désabonné(e) de l\'alerte '.$libelle.'.');
    }
}
