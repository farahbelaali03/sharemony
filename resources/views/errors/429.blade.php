{{-- Trop de tentatives (limite de connexion) --}}
@extends('layouts.app')

@section('titre', 'Trop de tentatives')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/erreur.css') }}">
@endpush

@section('contenu')
    <div class="conteneur">
        <section class="erreur">
            <img class="erreur-photo" src="{{ asset('images/erreurs/404.jpg') }}" alt="" width="1176" height="600">
            <div class="erreur-corps">
                <p class="erreur-code">Erreur 429</p>
                <h1>Un peu de patience.</h1>
                <p class="erreur-texte muet">Trop de tentatives en peu de temps. Attendez une minute avant de réessayer.</p>
                <div class="erreur-actions">
                    <a class="bouton bouton-plein" href="{{ url('/') }}">Retour à l'accueil</a>
                </div>
            </div>
        </section>
    </div>
@endsection
