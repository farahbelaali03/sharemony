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

            @if ($demande)
                <p class="offre-lancement">Votre demande de {{ $demande->duree_jours }} jours, envoyée le {{ $demande->date_demande->format('d/m/Y') }}, est en attente de validation par l'administration.</p>
            @else
            <form method="POST" action="{{ url('/Objets/premium/'.$objet->id) }}">
                @csrf

                <div class="durees">
                    @foreach ([7, 15, 30] as $jours)
                        <label class="duree">
                            <span class="duree-jours">{{ $jours }} jours</span>
                            {{-- prix prévu (business model), offert pendant le lancement --}}
                            <span class="duree-prix"><s>{{ [7 => 29, 15 => 49, 30 => 89][$jours] }} DH</s> Offert</span>
                            <input type="radio" name="duree" value="{{ $jours }}" @checked(old('duree', 15) == $jours)>
                        </label>
                    @endforeach
                </div>
                @error('duree') <p class="message-erreur">{{ $message }}</p> @enderror
                <p class="offre-lancement">Offre de lancement : le premium est gratuit et aucun paiement n'est demandé (le paiement en ligne arrive bientôt). Votre demande est validée par l'administration et le premium démarre à sa validation.</p>

                <button type="submit" class="btn btn-or btn-large" id="bouton-activer">Envoyer la demande</button>
            </form>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/premium.js') }}"></script>
@endpush
