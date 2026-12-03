{{-- Formulaire expiré (jeton CSRF trop ancien) --}}
@extends('layouts.app')

@section('titre', 'Page expirée')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/erreur.css') }}">
@endpush

@section('contenu')
    <div class="conteneur">
        <section class="erreur">
            <img class="erreur-photo" src="{{ asset('images/erreurs/404.jpg') }}" alt="" width="1176" height="600">
            <div class="erreur-corps">
                <p class="erreur-code">Erreur 419</p>
                <h1>Le temps est écoulé.</h1>
                <p class="erreur-texte muet">La page est restée ouverte trop longtemps. Revenez en arrière, rechargez la page et renvoyez le formulaire.</p>
                <div class="erreur-actions">
                    <a class="bouton bouton-plein" href="{{ url()->previous() }}">Revenir à la page</a>
                </div>
            </div>
        </section>
    </div>
@endsection
