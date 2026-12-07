{{-- Erreur du serveur --}}
@extends('layouts.app')

@section('titre', 'Erreur du serveur')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/erreur.css') }}">
@endpush

@section('contenu')
    <div class="conteneur">
        <section class="erreur">
            <img class="erreur-photo" src="{{ asset('images/erreurs/404.jpg') }}" alt="" width="1176" height="600">
            <div class="erreur-corps">
                <p class="erreur-code">Erreur 500</p>
                <h1>Petit couac.</h1>
                <p class="erreur-texte muet">Une erreur inattendue s'est produite. Réessayez dans un instant.</p>
                <div class="erreur-actions">
                    <a class="bouton bouton-plein" href="{{ url('/') }}">Retour à l'accueil</a>
                </div>
            </div>
        </section>
    </div>
@endsection
