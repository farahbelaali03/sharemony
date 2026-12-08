<?php

namespace App\Http\Controllers;

use App\Http\Requests\AjouterObjetRequest;
use App\Http\Requests\ModifierObjetRequest;
use App\Models\Avis;
use App\Models\Categorie;
use App\Models\Objet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ObjetsController extends Controller
{
    // EF-06 : afficher le formulaire « Ajouter une annonce »
    public function afficherAjout()
    {
        $categories = Categorie::orderBy('nom')->get();

        return view('objets.ajouter', ['categories' => $categories, 'objet' => null]);
    }

    // EF-06, RG-02 : enregistrer l'annonce et ses photos (1 à 5) dans une transaction
    public function ajouter(AjouterObjetRequest $request)
    {
        $objet = DB::transaction(function () use ($request) {
            $objet = new Objet;
            $objet->id_partenaire = $request->user()->id;
            $this->remplir($objet, $request);
            $objet->save();

            $this->enregistrerPhotos($objet, $request->file('photos'));

            return $objet;
        });

        return redirect('/Objets/mesAnnonces')
            ->with('succes', 'Votre annonce « '.$objet->titre.' » est publiée.');
    }

    // EF-07 : même formulaire que l'ajout, déjà rempli avec l'annonce
    public function afficherModification(Objet $objet)
    {
        abort_if($objet->id_partenaire != auth()->id(), 403);
        // une annonce retirée par l'administration ne se modifie plus
        abort_if($objet->statut === 'retiree', 403);

        $categories = Categorie::orderBy('nom')->get();

        return view('objets.ajouter', ['categories' => $categories, 'objet' => $objet->load('photos')]);
    }

    // EF-07 : enregistrer les modifications (les photos changent seulement si on en choisit de nouvelles)
    public function modifier(ModifierObjetRequest $request, Objet $objet)
    {
        abort_if($objet->statut === 'retiree', 403);

        DB::transaction(function () use ($request, $objet) {
            $this->remplir($objet, $request);
            $objet->save();

            if ($request->hasFile('photos')) {
                // les nouvelles photos remplacent les anciennes
                foreach ($objet->photos as $photo) {
                    Storage::delete($photo->chemin);
                    $photo->delete();
                }
                $this->enregistrerPhotos($objet, $request->file('photos'));
            }
        });

        return redirect('/Objets/mesAnnonces')
            ->with('succes', 'Votre annonce « '.$objet->titre.' » est modifiée.');
    }

    // EF-07 : annonces du partenaire connecté, onglets « Actives » et « Archivées » (RG-11)
    public function mesAnnonces(Request $request)
    {
        $onglet = $request->query('onglet') === 'archivees' ? 'archivees' : 'actives';

        $mesObjets = Objet::where('id_partenaire', auth()->id());
        $nbActives = (clone $mesObjets)->where('statut', 'active')->count();
        $nbArchivees = (clone $mesObjets)->where('statut', '!=', 'active')->count();

        if ($onglet === 'actives') {
            $mesObjets->where('statut', 'active');
        } else {
            $mesObjets->where('statut', '!=', 'active');
        }

        $objets = $mesObjets->with(['photos', 'premiums'])
            ->orderByDesc('date_creation')
            ->get();

        // note de chaque objet : moyenne des notes « état » des avis publiés des clients
        $notes = [];
        foreach ($objets as $objet) {
            $notes[$objet->id] = Avis::where('publie', true)
                ->where('type', 'client_vers_partenaire')
                ->whereHas('reservation', fn ($q) => $q->where('id_objet', $objet->id))
                ->avg('note_etat');
        }

        return view('objets.mes-annonces', [
            'objets' => $objets,
            'notes' => $notes,
            'onglet' => $onglet,
            'nbActives' => $nbActives,
            'nbArchivees' => $nbArchivees,
        ]);
    }

    // EF-07, RG-11 : archiver une annonce (elle disparaît de la recherche)
    public function archiver(Objet $objet)
    {
        abort_if($objet->id_partenaire != auth()->id(), 403);

        // une location confirmée pas encore terminée : on ne peut pas archiver
        $locationEnCours = $objet->reservations()
            ->where('statut', 'confirmee')
            ->whereDate('date_fin', '>=', today())
            ->orderBy('date_fin')
            ->first();

        if ($locationEnCours) {
            return redirect('/Objets/mesAnnonces')
                ->with('erreur', 'Impossible d\'archiver « '.$objet->titre.' » : une location est confirmée jusqu\'au '
                    .$locationEnCours->date_fin->format('d/m/Y').'.');
        }

        DB::transaction(function () use ($objet) {
            $objet->statut = 'archivee';
            $objet->save();

            // RG-07 : les demandes encore en attente sont refusées, les dates sont libérées
            $objet->reservations()->where('statut', 'en_attente')->update(['statut' => 'refusee']);
        });

        return redirect('/Objets/mesAnnonces')
            ->with('succes', 'L\'annonce « '.$objet->titre.' » est archivée.');
    }

    // RG-11 : remettre en ligne une annonce archivée par son propriétaire
    // (une annonce retirée par l'administration reste retirée)
    public function republier(Objet $objet)
    {
        abort_if($objet->id_partenaire != auth()->id(), 403);

        if ($objet->statut !== 'archivee') {
            return redirect('/Objets/mesAnnonces?onglet=archivees')
                ->with('erreur', 'L\'annonce « '.$objet->titre.' » ne peut pas être republiée.');
        }

        $objet->statut = 'active';
        $objet->save();

        return redirect('/Objets/mesAnnonces')
            ->with('succes', 'Annonce republiée : « '.$objet->titre.' » est de nouveau visible dans la recherche.');
    }

    // champs du formulaire, communs à l'ajout et à la modification
    private function remplir(Objet $objet, AjouterObjetRequest $request): void
    {
        $donnees = $request->safe()->except(['photos', 'quartier']);
        $donnees['livraison_possible'] = $request->boolean('livraison_possible');
        $donnees['frais_livraison'] = $donnees['livraison_possible'] ? ($request->frais_livraison ?? 0) : 0;

        $objet->fill($donnees);

        // le quartier n'est pas dans $fillable du modèle Objet, on le remplit à part
        $objet->quartier = $request->quartier;
    }

    // chaque photo va dans storage/app/private/photos/<id de l'objet>/ avec un nom aléatoire
    private function enregistrerPhotos(Objet $objet, array $fichiers): void
    {
        foreach (array_values($fichiers) as $numero => $fichier) {
            $chemin = $fichier->store('photos/'.$objet->id);
            $objet->photos()->create(['chemin' => $chemin, 'ordre' => $numero + 1]);
        }
    }
}
