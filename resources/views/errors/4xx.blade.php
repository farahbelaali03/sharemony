{{-- Autres erreurs 4xx (405, 413...) : même gabarit que les autres pages d'erreur, sans détail technique --}}
@extends('layouts.app')

@section('titre', 'Requête refusée')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/erreur.css') }}">
@endpush

@section('contenu')
    <div class="conteneur">
        <section class="erreur">
            <img class="erreur-photo" src="{{ asset('images/erreurs/404.jpg') }}" alt="" width="1176" height="600">
            <div class="erreur-corps">
                <p class="erreur-code">Erreur {{ $exception->getStatusCode() }}</p>
                <h1>Hors tempo.</h1>
                <p class="erreur-texte muet">Cette demande n'est pas possible. Revenez à l'accueil pour continuer.</p>
                <div class="erreur-actions">
                    <a class="bouton bouton-plein" href="{{ url('/') }}">Retour à l'accueil</a>
                </div>
            </div>
        </section>
    </div>
@endsection
