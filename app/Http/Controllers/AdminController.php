<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategorieRequest;
use App\Models\Categorie;
use App\Models\Objet;
use App\Models\Premium;
use App\Models\Utilisateur;
use App\Services\Agent;
use Illuminate\Http\Request;

// EF-26 : espace administrateur (catégories, comptes, annonces)
class AdminController extends Controller
{
    // tableau de bord : quelques chiffres et les liens vers les 3 pages
    public function index()
    {
        return view('admin.index', [
            'nbMembres' => Utilisateur::where('role', 'membre')->count(),
            'nbInactifs' => Utilisateur::where('actif', false)->count(),
            'nbAnnonces' => Objet::where('statut', 'active')->count(),
            'nbRetirees' => Objet::where('statut', 'retiree')->count(),
            'nbCategories' => Categorie::count(),
        ]);
    }

    // ---------- Catégories ----------

    public function categories()
    {
        $categories = Categorie::withCount('objets')->orderBy('nom')->get();

        return view('admin.categories', ['categories' => $categories]);
    }

    public function ajouterCategorie(CategorieRequest $request)
    {
        Categorie::create(['nom' => $request->nom]);

        return redirect('/Admin/categories')->with('succes', 'Catégorie « '.$request->nom.' » ajoutée.');
    }

    public function modifierCategorie(CategorieRequest $request, Categorie $categorie)
    {
        $categorie->update(['nom' => $request->nom]);

        return redirect('/Admin/categories')->with('succes', 'Catégorie renommée en « '.$categorie->nom.' ».');
    }

    public function supprimerCategorie(Categorie $categorie)
    {
        // on ne supprime pas une catégorie utilisée par des annonces (même archivées)
        if ($categorie->objets()->exists()) {
            return redirect('/Admin/categories')
                ->with('erreur', 'Impossible de supprimer « '.$categorie->nom.' » : des annonces l\'utilisent.');
        }

        $categorie->delete();

        return redirect('/Admin/categories')->with('succes', 'Catégorie « '.$categorie->nom.' » supprimée.');
    }

    // ---------- Utilisateurs ----------

    public function utilisateurs(Request $request)
    {
        $email = trim((string) $request->query('email'));

        $utilisateurs = Utilisateur::query()
            ->when($email !== '', fn ($q) => $q->where('email', 'like', '%'.$email.'%'))
            ->withCount('objets')
            ->orderByDesc('date_inscription')
            ->paginate(20)
            ->withQueryString();

        return view('admin.utilisateurs', ['utilisateurs' => $utilisateurs, 'email' => $email]);
    }

    // activer ou désactiver un compte (un compte désactivé ne peut plus se connecter
    // et ses annonces ne sont plus visibles dans la recherche)
    public function activer(Request $request, Utilisateur $utilisateur)
    {
        if ($utilisateur->id === auth()->id()) {
            return back()->with('erreur', 'Vous ne pouvez pas désactiver votre propre compte.');
        }

        // pour désactiver, la raison est obligatoire (comme pour le retrait d'une annonce)
        if ($utilisateur->actif) {
            $request->validate([
                'raison' => ['required', 'string', 'max:255'],
            ], [
                'raison.required' => 'Indiquez la raison de la désactivation.',
                'raison.max' => 'La raison ne doit pas dépasser 255 caractères.',
            ]);
        }

        $utilisateur->actif = ! $utilisateur->actif;
        $utilisateur->save();

        // on prévient le membre par email (désactivé, il ne peut plus voir ses notifications)
        app(Agent::class)->prevenirCompte($utilisateur, $request->raison);

        $etat = $utilisateur->actif ? 'réactivé' : 'désactivé';

        return back()->with('succes', 'Le compte de '.$utilisateur->surnom.' est '.$etat.'.');
    }

    // ---------- Annonces ----------

    public function objets(Request $request)
    {
        $titre = trim((string) $request->query('titre'));
        $statut = in_array($request->query('statut'), ['active', 'archivee', 'retiree'], true)
            ? $request->query('statut')
            : null;

        $objets = Objet::with(['partenaire', 'categorie'])
            ->when($titre !== '', fn ($q) => $q->where('titre', 'like', '%'.$titre.'%'))
            ->when($statut, fn ($q) => $q->where('statut', $statut))
            ->orderByDesc('date_creation')
            ->paginate(20)
            ->withQueryString();

        return view('admin.objets', ['objets' => $objets, 'titre' => $titre, 'statut' => $statut]);
    }

    // retirer une annonce qui ne respecte pas les règles du site
    public function retirer(Request $request, Objet $objet)
    {
        $request->validate([
            'raison' => ['required', 'string', 'max:255'],
        ], [
            'raison.required' => 'Indiquez la raison du retrait.',
            'raison.max' => 'La raison ne doit pas dépasser 255 caractères.',
        ]);

        if ($objet->statut === 'retiree') {
            return back()->with('erreur', 'Cette annonce est déjà retirée.');
        }

        // clients à prévenir, lus avant de changer les statuts
        $demandes = $objet->reservations()->with('client')->where('statut', 'en_attente')->get();
        $aVenir = $objet->reservations()->with('client')->where('statut', 'confirmee')
            ->whereDate('date_debut', '>', today())->get();

        $objet->statut = 'retiree';
        $objet->save();

        // RG-07 : comme pour l'archivage, les demandes encore en attente sont refusées
        $objet->reservations()->where('statut', 'en_attente')->update(['statut' => 'refusee']);

        // les réservations acceptées qui n'ont pas encore commencé sont annulées
        // (une location déjà commencée n'est pas touchée : le client a l'instrument)
        $objet->reservations()->whereIn('id', $aVenir->pluck('id'))->update(['statut' => 'annulee']);

        // une annonce retirée ne garde pas son option premium (RG-12)
        Premium::where('id_objet', $objet->id)->update(['actif' => false]);

        // on prévient le propriétaire (avec la raison) et les clients touchés (EF-21)
        app(Agent::class)->notifierRetrait($objet, $request->raison, $demandes, $aVenir);

        return back()->with('succes', 'Annonce « '.$objet->titre.' » retirée.');
    }
}
