<?php

namespace App\Http\Controllers;

use App\Http\Requests\AjouterObjetRequest;
use App\Http\Requests\ModifierObjetRequest;
use App\Models\Categorie;
use App\Models\Objet;
use App\Services\Agent;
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
    // (elle reste en attente jusqu'à la validation par l'administration)
    public function ajouter(AjouterObjetRequest $request)
    {
        $objet = DB::transaction(function () use ($request) {
            $objet = new Objet;
            $objet->id_partenaire = $request->user()->id;
            $objet->statut = 'en_attente';
            $this->remplir($objet, $request);
            $objet->save();

            $this->enregistrerPhotos($objet, $request->file('photos'));

            return $objet;
        });

        return redirect('/Objets/mesAnnonces')
            ->with('succes', 'Votre annonce « '.$objet->titre.' » est envoyée. Elle sera en ligne dès sa validation par l\'administration.');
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

    // EF-07 : enregistrer les modifications (on retire ou on ajoute les photos une par une)
    public function modifier(ModifierObjetRequest $request, Objet $objet)
    {
        $modifiee = false;

        // une annonce refusée et corrigée repasse en validation
        $renvoyee = $objet->statut === 'refusee';
        if ($renvoyee) {
            $objet->statut = 'en_attente';
        }

        DB::transaction(function () use ($request, $objet, &$modifiee) {
            $this->remplir($objet, $request);
            $modifiee = $objet->isDirty();
            $objet->save();

            // photos retirées avec × (seulement celles de cette annonce)
            $retirees = $objet->photos()->whereIn('id', $request->input('photos_supprimees', []))->get();
            $modifiee = $modifiee || $retirees->isNotEmpty() || $request->hasFile('photos');
            foreach ($retirees as $photo) {
                Storage::delete($photo->chemin);
                $photo->delete();
            }

            // les nouvelles photos s'ajoutent à la suite des anciennes
            if ($request->hasFile('photos')) {
                $this->enregistrerPhotos($objet, $request->file('photos'), (int) $objet->photos()->max('ordre'));
            }
        });

        // alertes (EF-23) : seulement si l'annonce a vraiment changé (champ, photo ajoutée ou retirée)
        if ($modifiee) {
            app(Agent::class)->notifierAbonnes($objet, nouvelle: false);
        }

        return redirect('/Objets/mesAnnonces')
            ->with('succes', 'Votre annonce « '.$objet->titre.' » est '.($renvoyee ? 'corrigée et renvoyée en validation.' : 'modifiée.'));
    }

    // EF-07 : annonces du partenaire connecté, onglets « Actives » et « Archivées » (RG-11)
    public function mesAnnonces(Request $request)
    {
        $onglet = $request->query('onglet') === 'archivees' ? 'archivees' : 'actives';
        // une annonce en attente de validation est rangée avec les actives
        $actives = ['active', 'en_attente'];

        $mesObjets = Objet::where('id_partenaire', auth()->id());
        $nbActives = (clone $mesObjets)->whereIn('statut', $actives)->count();
        $nbArchivees = (clone $mesObjets)->whereNotIn('statut', $actives)->count();

        if ($onglet === 'actives') {
            $mesObjets->whereIn('statut', $actives);
        } else {
            $mesObjets->whereNotIn('statut', $actives);
        }

        // avecNotes() : même calcul de note que la recherche (note_objet), en une seule requête
        $objets = $mesObjets->avecNotes()
            ->with(['photos', 'premiums', 'demandePremiumEnAttente'])
            ->orderByDesc('date_creation')
            ->get();

        $notes = $objets->pluck('note_objet', 'id');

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

        // seule une annonce en ligne s'archive (sinon une annonce en attente ou retirée
        // pourrait revenir en ligne avec « Republier » sans passer par l'administration)
        if ($objet->statut !== 'active') {
            return redirect('/Objets/mesAnnonces')
                ->with('erreur', 'L\'annonce « '.$objet->titre.' » ne peut pas être archivée.');
        }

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
        $donnees = $request->safe()->except(['photos', 'photos_supprimees', 'quartier']);
        $donnees['livraison_possible'] = $request->boolean('livraison_possible');
        $donnees['frais_livraison'] = $donnees['livraison_possible'] ? ($request->frais_livraison ?? 0) : 0;

        $objet->fill($donnees);

        // le quartier n'est pas dans $fillable du modèle Objet, on le remplit à part
        $objet->quartier = $request->quartier;
    }

    // chaque photo va dans storage/app/private/photos/<id de l'objet>/ avec un nom aléatoire
    // ($depart = ordre de la dernière photo déjà enregistrée, 0 pour une nouvelle annonce)
    private function enregistrerPhotos(Objet $objet, array $fichiers, int $depart = 0): void
    {
        foreach (array_values($fichiers) as $numero => $fichier) {
            $chemin = $fichier->store('photos/'.$objet->id);
            $objet->photos()->create(['chemin' => $chemin, 'ordre' => $depart + $numero + 1]);
        }
    }
}
