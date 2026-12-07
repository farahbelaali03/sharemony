@extends('layouts.app')

@section('titre', $membre->surnom)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/recherche.css') }}">
    <link rel="stylesheet" href="{{ asset('css/fiche.css') }}">
@endpush

@section('contenu')
    <div class="conteneur">
        <div class="fiche-proprietaire profil-entete">
            <span class="avatar">{{ mb_strtoupper(mb_substr($membre->surnom, 0, 1)) }}</span>
            <span>
                <strong class="fiche-proprietaire-nom">{{ $membre->surnom }}</strong><br>
                <span class="muet">
                    @if ($membre->ville){{ $membre->ville }} · @endif
                    Membre depuis {{ $membre->date_inscription?->translatedFormat('F Y') }}
                </span>
            </span>
        </div>

        <div class="fiche-chiffres">
            <div class="chiffre">
                <strong><x-etoiles :note="$note" /></strong>
                <span class="muet">Sympathie ({{ $nombreAvis }} avis)</span>
            </div>
            <div class="chiffre">
                <strong>{{ $locations }}</strong>
                <span class="muet">{{ $locations > 1 ? 'locations terminées' : 'location terminée' }}</span>
            </div>
            <div class="chiffre">
                <strong>{{ $objets->count() }}</strong>
                <span class="muet">{{ $objets->count() > 1 ? 'annonces en ligne' : 'annonce en ligne' }}</span>
            </div>
        </div>

        <h2>Ses instruments</h2>
        @if ($objets->isEmpty())
            <p class="muet">Aucune annonce en ligne pour le moment.</p>
        @else
            <div class="grille-cartes">
                @foreach ($objets as $objet)
                    <x-carte-objet :objet="$objet" />
                @endforeach
            </div>
        @endif

        <section class="fiche-avis">
            <div class="fiche-avis-entete">
                <h2>Derniers avis</h2>
            </div>
            <div class="fiche-avis-liste">
                @forelse ($avis as $unAvis)
                    <article class="avis">
                        <p><strong>{{ $unAvis->auteur?->surnom }}</strong>
                            <span class="muet">· {{ $unAvis->reservation?->objet?->titre }} · {{ $unAvis->date_avis?->translatedFormat('F Y') }}</span> ·
                            <x-etoiles :note="$unAvis->note_sympathie" /></p>
                        @if ($unAvis->commentaire)
                            <p class="muet">« {{ $unAvis->commentaire }} »</p>
                        @endif
                    </article>
                @empty
                    <p class="muet">Aucun avis publié pour le moment.</p>
                @endforelse
            </div>
        </section>
    </div>
@endsection
