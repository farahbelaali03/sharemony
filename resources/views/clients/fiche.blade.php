@extends('layouts.app')

@section('titre', 'Fiche client')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/fiche.css') }}">
@endpush

@section('contenu')
    <div class="conteneur conteneur-etroit">
        <a class="fiche-retour muet" href="{{ url('/Reservations/demandes') }}">← Retour aux demandes</a>

        <h1>{{ $client->surnom }}</h1>
        <p class="muet">Fiche client</p>

        <div class="fiche-chiffres">
            <div class="chiffre">
                <strong><x-etoiles :note="$note" /></strong>
                <span class="muet">Note de sympathie</span>
            </div>
            <div class="chiffre">
                <strong>{{ $nombreAvis }}</strong>
                <span class="muet">{{ $nombreAvis > 1 ? 'avis reçus' : 'avis reçu' }}</span>
            </div>
            <div class="chiffre">
                <strong>{{ $objetsLoues }}</strong>
                <span class="muet">{{ $objetsLoues > 1 ? 'objets loués' : 'objet loué' }}</span>
            </div>
        </div>

        <p class="alerte alerte-info">Le nom, le téléphone et l'adresse du client restent cachés jusqu'à la confirmation de la réservation.</p>

        <h2>Avis des partenaires</h2>
        @forelse ($avis as $unAvis)
            <article class="avis">
                <p><strong>{{ $unAvis->auteur?->surnom }}</strong>
                    <x-etoiles :note="$unAvis->note_sympathie" />
                    <span class="muet">· {{ $unAvis->date_avis->format('d/m/Y') }}</span></p>
                @if ($unAvis->commentaire)
                    <p>{{ $unAvis->commentaire }}</p>
                @endif
            </article>
        @empty
            <p class="muet">Aucun avis publié pour ce client.</p>
        @endforelse
    </div>
@endsection
