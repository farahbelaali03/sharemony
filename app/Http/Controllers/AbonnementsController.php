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
    // Villes proposées pendant la saisie d'une alerte (les mêmes que pour publier une annonce).
    // On peut aussi taper une autre ville : le champ reste libre.
    private const VILLES_MAROC = [
        'Tétouan', 'Tanger', 'Rabat', 'Casablanca', 'Fès', 'Marrakech', 'Agadir', 'Meknès', 'Oujda', 'Kénitra',
        'Martil', 'M\'diq', 'Fnideq', 'Chefchaouen', 'Larache', 'Al Hoceïma', 'Nador', 'Mohammédia', 'El Jadida',
        'Safi', 'Essaouira', 'Béni Mellal', 'Ouarzazate', 'Laâyoune', 'Dakhla',
    ];

    public function index(Request $request)
    {
        $abonnements = Abonnement::de($request->user())
            ->with('categorie')
            ->orderByDesc('date_creation')
            ->orderByDesc('id')
            ->get();

        $categories = Categorie::orderBy('nom')->get();

        // les villes de la liste, plus celles déjà saisies librement dans des annonces (sans doublon)
        $villes = collect(self::VILLES_MAROC)
            ->merge(Objet::visibles()->distinct()->pluck('objet.ville'))
            ->unique(fn ($ville) => Abonnement::normaliser($ville))
            ->sortBy(fn ($ville) => Abonnement::normaliser($ville))
            ->values();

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
