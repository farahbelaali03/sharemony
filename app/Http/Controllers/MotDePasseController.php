<?php

namespace App\Http\Controllers;

use App\Models\Utilisateur;
use App\Services\Agent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;

class MotDePasseController extends Controller
{
    public function afficherDemande()
    {
        return view('utilisateurs.mot-de-passe-oublie');
    }

    // Même message dans tous les cas : on ne révèle pas si l'email existe (EF-04)
    public function envoyerLien(Request $request, Agent $agent)
    {
        $request->validate(['email' => ['required', 'email']]);

        $utilisateur = Utilisateur::where('email', $request->email)->where('actif', true)->first();

        if ($utilisateur) {
            $token = Password::createToken($utilisateur);
            $agent->envoyerLienMotDePasse($utilisateur, $token);
        }

        return back()->with('succes', 'Si un compte existe pour cet email, un lien de réinitialisation vient d’être envoyé.');
    }

    public function afficherReinitialisation(Request $request, string $token)
    {
        return view('utilisateurs.reinitialiser', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    public function reinitialiser(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $statut = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (Utilisateur $utilisateur, string $motDePasse) {
                // le cast « hashed » du modèle hache le mot de passe
                $utilisateur->mot_de_passe = $motDePasse;
                $utilisateur->save();
            }
        );

        if ($statut === Password::PASSWORD_RESET) {
            return redirect('/Utilisateurs/connexion')
                ->with('succes', 'Mot de passe modifié. Vous pouvez vous connecter.');
        }

        return back()
            ->withErrors(['email' => 'Lien invalide ou expiré. Refaites une demande.'])
            ->onlyInput('email');
    }
}
