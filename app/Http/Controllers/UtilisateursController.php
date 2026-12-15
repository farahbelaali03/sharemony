<?php

namespace App\Http\Controllers;

use App\Http\Requests\ConnexionRequest;
use App\Http\Requests\InscriptionRequest;
use App\Models\Utilisateur;
use App\Services\Agent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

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

    // Étape 1 : le mot de passe est vérifié, mais la connexion n'est PAS ouverte.
    // Un code à six chiffres est envoyé par email (EF-03).
    public function connexion(ConnexionRequest $request, Agent $agent)
    {
        $identifiants = [
            'email' => $request->email,
            'password' => $request->mot_de_passe,
            'actif' => true,
        ];

        if (! Auth::validate($identifiants)) {
            return back()
                ->withErrors(['email' => 'Identifiants incorrects.'])
                ->onlyInput('email');
        }

               $utilisateur = Utilisateur::where('email', $request->email)->firstOrFail();

        if (! $this->preparerCode($request, $utilisateur, $agent)) {
            return back()
                ->withErrors(['email' => 'L’email de connexion n’a pas pu être envoyé. Réessayez dans quelques minutes.'])
                ->onlyInput('email');
        }

        return redirect('/Utilisateurs/code');
    }

    public function afficherCode(Request $request)
    {
        if (! $request->session()->has('2fa_id')) {
            return $this->retourConnexion($request, 'Connectez-vous d’abord avec votre email et votre mot de passe.');
        }

        return view('utilisateurs.code');
    }

    // Étape 2 : vérification du code. Usage unique, valable 10 minutes (RG-14).
    public function verifierCode(Request $request)
    {
        $request->validate(['code' => ['required', 'digits:6']]);

        if (! $request->session()->has('2fa_id')) {
            return $this->retourConnexion($request, 'Connectez-vous d’abord avec votre email et votre mot de passe.');
        }

        if (now()->timestamp > $request->session()->get('2fa_expire')) {
            $this->oublierCode($request);

            return $this->retourConnexion($request, 'Le code a expiré. Reconnectez-vous pour en recevoir un nouveau.');
        }

        if (! Hash::check($request->code, $request->session()->get('2fa_code'))) {
            return back()->withErrors(['code' => 'Code incorrect.']);
        }

        $utilisateur = Utilisateur::find($request->session()->get('2fa_id'));
        $this->oublierCode($request);

        if (! $utilisateur || ! $utilisateur->actif) {
            return $this->retourConnexion($request, 'Ce compte n’est pas disponible.');
        }

        Auth::login($utilisateur);
        $request->session()->regenerate();

        return redirect()->intended('/');
    }

    public function renvoyerCode(Request $request, Agent $agent)
    {
        if (! $request->session()->has('2fa_id')) {
            return $this->retourConnexion($request, 'Connectez-vous d’abord avec votre email et votre mot de passe.');
        }

                $utilisateur = Utilisateur::findOrFail($request->session()->get('2fa_id'));

        if (! $this->preparerCode($request, $utilisateur, $agent)) {
            return back()->withErrors(['code' => 'Le code n’a pas pu être envoyé. Réessayez dans quelques minutes.']);
        }

        return back()->with('succes', 'Un nouveau code vient de vous être envoyé.');
    
        }


    public function deconnexion(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

        private function preparerCode(Request $request, Utilisateur $utilisateur, Agent $agent): bool
    {
        $code = (string) random_int(100000, 999999);

        $request->session()->put([
            '2fa_id' => $utilisateur->id,
            '2fa_code' => Hash::make($code),
            '2fa_expire' => now()->addMinutes(10)->timestamp,
        ]);

        if ($agent->envoyerCode($utilisateur, $code)) {
            return true;
        }

        $this->oublierCode($request); // un code jamais reçu ne doit pas rester valable

        return false;
    }

    private function oublierCode(Request $request): void
    {
        $request->session()->forget(['2fa_id', '2fa_code', '2fa_expire']);
    }

    private function retourConnexion(Request $request, string $message)
    {
        return redirect('/Utilisateurs/connexion')->withErrors(['email' => $message]);
    }
}
