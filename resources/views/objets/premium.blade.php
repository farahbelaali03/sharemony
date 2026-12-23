@extends('layouts.app')

@section('titre', 'Option premium')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/annonces.css') }}">
@endpush

@php
    // « Votre violoncelle en première page. » : premier mot du titre de l'annonce
    $instrument = mb_strtolower(explode(' ', trim($objet->titre))[0]);
@endphp

@section('contenu')
<div class="page-annonce">
    <a href="{{ url('/Objets/mesAnnonces') }}" class="retour">
        <svg class="icone" viewBox="0 0 24 24"><path d="M19 12H5m6-6-6 6 6 6"/></svg>
        Retour à mes annonces
    </a>

    <div class="page-premium">
        <div class="photo">
            @if ($objet->photos->isNotEmpty())
                <img src="{{ url('/Photos/'.$objet->photos->first()->id) }}" alt="{{ $objet->titre }}">
            @endif
        </div>

        <div class="choix-premium">
            <p class="texte-premium">★ Premium</p>
            <h1>Votre {{ $instrument }} en première page.</h1>
            <p class="sous-titre">{{ $objet->titre }} · {{ number_format($objet->prix_jour, 0, ',', ' ') }} DH / jour</p>

            @if ($enCours)
                <p class="muet petit">Déjà premium jusqu'au {{ $enCours->date_fin->format('d/m/Y') }} : la durée choisie s'ajoute à cette date.</p>
            @endif

            <form method="POST" action="{{ url('/Objets/premium/'.$objet->id) }}">
                @csrf

                <div class="durees">
                    @foreach ($prix as $jours => $montant)
                        <label class="duree">
                            <span class="duree-jours">{{ $jours }} jours</span>
                            <span class="duree-prix">{{ $montant }} DH</span>
                            <input type="radio" name="duree" value="{{ $jours }}" data-prix="{{ $montant }}" @checked(old('duree', 15) == $jours)>
                        </label>
                    @endforeach
                </div>
                @error('duree') <p class="message-erreur">{{ $message }}</p> @enderror
                <p class="offre-lancement">Paiement sécurisé par carte sur la page de Stripe. Le premium démarre dès que le paiement est confirmé.</p>

                <button type="submit" class="btn btn-or btn-large" id="bouton-activer">Payer</button>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/premium.js') }}"></script>
@endpush
