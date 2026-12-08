<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfilRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class ProfilController extends Controller
{
    // Affiche la page « Mon profil »
    public function afficher(): View
    {
        return view('utilisateurs.profil', [
            'utilisateur' => auth()->user(),
        ]);
    }

    // Met à jour les informations personnelles (sans l'email)
    public function modifier(ProfilRequest $request): RedirectResponse
    {
        $utilisateur = auth()->user();

        $utilisateur->update($request->only([
            'nom',
            'prenom',
            'surnom',
            'telephone',
            'adresse',
            'ville',
        ]));

        return redirect()->route('profil')->with('succes', 'Profil mis à jour.');
    }

    // Change le mot de passe après vérification de l'ancien
    public function changerMotDePasse(Request $request): RedirectResponse
    {
        $request->validate([
            'ancien' => ['required', 'string'],
            'nouveau' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'nouveau.confirmed' => 'Les deux mots de passe ne sont pas identiques.',
        ]);

        $utilisateur = auth()->user();

        if (! Hash::check($request->ancien, $utilisateur->mot_de_passe)) {
            return back()->withErrors([
                'ancien' => 'Ancien mot de passe incorrect.',
            ]);
        }

        $utilisateur->update([
            'mot_de_passe' => Hash::make($request->nouveau),
        ]);

        $request->session()->regenerate();

        return redirect()->route('profil')->with('succes', 'Mot de passe mis à jour.');
    }
}