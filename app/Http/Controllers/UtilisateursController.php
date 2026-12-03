<?php

namespace App\Http\Controllers;

use App\Http\Requests\ConnexionRequest;
use App\Http\Requests\InscriptionRequest;
use App\Models\Utilisateur;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UtilisateursController extends Controller
{
    public function afficherInscription()
    {
        return view('utilisateurs.inscription');
    }

    public function inscription(InscriptionRequest $request)
    {
        $utilisateur = Utilisateur::create($request->validated() + ['role' => 'membre']);

        Auth::login($utilisateur);
        $request->session()->regenerate();

        return redirect('/')->with('succes', 'Bienvenue sur Sharemony !');
    }

    public function afficherConnexion()
    {
        return view('utilisateurs.connexion');
    }

    public function connexion(ConnexionRequest $request)
    {
        $identifiants = [
            'email' => $request->email,
            'password' => $request->mot_de_passe,
            'actif' => true,
        ];

        if (! Auth::attempt($identifiants)) {
            return back()
                ->withErrors(['email' => 'Identifiants incorrects.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended('/');
    }

    public function deconnexion(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
