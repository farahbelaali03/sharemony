<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfilRequest;
use Illuminate\Http\Request;

class ProfilController extends Controller
{
    // EF-05 : voir et modifier ses informations (l'email ne change pas)
    public function afficher(Request $request)
    {
        return view('utilisateurs.profil', ['utilisateur' => $request->user()]);
    }

    public function modifier(ProfilRequest $request)
    {
        $utilisateur = $request->user();
        $utilisateur->update($request->safe()->only(['surnom', 'nom', 'prenom', 'telephone', 'adresse', 'ville']));

        if ($request->filled('nouveau_mot_de_passe')) {
            // le cast « hashed » du modèle hache le mot de passe
            $utilisateur->mot_de_passe = $request->nouveau_mot_de_passe;
            $utilisateur->save();
        }

        return back()->with('succes', 'Profil mis à jour.');
    }
}
