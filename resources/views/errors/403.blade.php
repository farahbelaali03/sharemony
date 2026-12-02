{{-- Accès refusé (maquette 23, RG-13) --}}
@extends('layouts.app')

@section('titre', 'Accès refusé')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/erreur.css') }}">
@endpush

@section('contenu')
    <div class="conteneur">
        <section class="erreur">
            <img class="erreur-photo" src="{{ asset('images/erreurs/403.jpg') }}" alt="" width="1176" height="600">
            <div class="erreur-corps">
                <p class="erreur-code">Erreur 403</p>
                <h1>Partition privée.</h1>
                <p class="erreur-texte muet">Cette page est réservée à un autre type de compte.</p>
                <div class="erreur-actions">
                    <a class="bouton bouton-plein" href="{{ url('/') }}">Retour à l'accueil</a>
                    @auth
                        <form method="POST" action="{{ url('/Utilisateurs/deconnexion') }}">
                            @csrf
                            <button type="submit" class="bouton">Changer de compte</button>
                        </form>
                    @else
                        <a class="bouton" href="{{ url('/Utilisateurs/connexion') }}">Se connecter</a>
                    @endauth
                </div>
            </div>
        </section>
    </div>
@endsection
