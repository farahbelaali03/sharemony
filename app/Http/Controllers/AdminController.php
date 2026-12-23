<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategorieRequest;
use App\Models\Categorie;
use App\Models\Objet;
use App\Models\Paiement;
use App\Models\Premium;
use App\Models\Utilisateur;
use App\Services\Agent;
use App\Services\Caisse;
use Illuminate\Http\Request;

// EF-26 : espace administrateur (catégories, comptes, annonces, paiements)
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
            'nbPaiements' => Paiement::where('statut', 'paye')->count(),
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
            $this->exigerRaison($request, 'de la désactivation');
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
        $this->exigerRaison($request, 'du retrait');

        if ($objet->statut !== 'active') {
            return back()->with('erreur', 'Cette annonce n\'est pas en ligne.');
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

        // les locations annulées déjà payées sont remboursées
        foreach ($aVenir as $reservation) {
            app(Caisse::class)->rembourserReservation($reservation);
        }

        return back()->with('succes', 'Annonce « '.$objet->titre.' » retirée.');
    }

    // annuler un retrait : l'annonce revient en ligne et le propriétaire est prévenu
    // (les réservations déjà annulées et le premium arrêté ne reviennent pas)
    public function remettre(Objet $objet)
    {
        if ($objet->statut !== 'retiree') {
            return back()->with('erreur', 'Cette annonce n\'est pas retirée.');
        }

        // les annonces d'un compte désactivé ne sont pas visibles
        if (! $objet->partenaire->actif) {
            return back()->with('erreur', 'Le compte du propriétaire est désactivé : réactivez-le d\'abord.');
        }

        $objet->statut = 'active';
        $objet->save();

        app(Agent::class)->notifierRemise($objet);

        return back()->with('succes', 'Annonce « '.$objet->titre.' » remise en ligne.');
    }

    // ---------- Paiements ----------

    public function paiements()
    {
        // les paiements abandonnés ne sont pas affichés ; ceux à rembourser passent en premier
        $paiements = Paiement::with(['utilisateur', 'objet', 'reservation'])
            ->where('statut', '!=', 'en_attente')
            ->orderByRaw("statut = 'a_rembourser' desc")
            ->orderByDesc('date_paiement')
            ->paginate(20);

        return view('admin.paiements', [
            'paiements' => $paiements,
            'total' => Paiement::where('statut', 'paye')->sum('montant'),
        ]);
    }

    // réessayer un remboursement qui n'est pas passé
    public function rembourser(Paiement $paiement, Caisse $caisse)
    {
        if ($paiement->statut !== 'a_rembourser') {
            return back()->with('erreur', 'Ce paiement n\'est pas à rembourser.');
        }

        return $caisse->rembourser($paiement)
            ? back()->with('succes', 'Paiement remboursé à '.$paiement->utilisateur->surnom.'.')
            : back()->with('erreur', 'Stripe n\'a pas répondu : réessayez plus tard.');
    }

    // raison obligatoire pour une décision négative (désactivation, retrait, refus)
    private function exigerRaison(Request $request, string $action): void
    {
        $request->validate([
            'raison' => ['required', 'string', 'max:255'],
        ], [
            'raison.required' => 'Indiquez la raison '.$action.'.',
            'raison.max' => 'La raison ne doit pas dépasser 255 caractères.',
        ]);
    }
}
