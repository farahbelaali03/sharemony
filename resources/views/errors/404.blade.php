{{-- Page introuvable (maquette 24) --}}
@extends('layouts.app')

@section('titre', 'Page introuvable')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/erreur.css') }}">
@endpush

@section('contenu')
    <div class="conteneur">
        <section class="erreur">
            <img class="erreur-photo" src="{{ asset('images/erreurs/404.jpg') }}" alt="" width="1176" height="600">
            <div class="erreur-corps">
                <p class="erreur-code">Erreur 404</p>
                <h1>Fausse note.</h1>
                <p class="erreur-texte muet">Cette page n'existe pas, ou l'annonce a été archivée.</p>
                <div class="erreur-actions">
                    <a class="bouton bouton-plein" href="{{ url('/') }}">Retour à l'accueil</a>
                    <a class="bouton" href="{{ url('/Recherche') }}">Rechercher un instrument</a>
                </div>
            </div>
        </section>
    </div>
@endsection
