@extends('layouts.app')

@section('titre', 'Accueil')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/recherche.css') }}">
@endpush

@php
    // Photo de chaque famille (maquette 01) : repérée par un mot du nom de la catégorie.
    $photosFamilles = ['cord' => 'violoncelle', 'vent' => 'clarinette', 'percu' => 'caisse-claire', 'clavier' => 'touches', 'tradi' => 'qanoun', 'sono' => 'micro'];
    $photoFamille = function (string $nom) use ($photosFamilles) {
        $nom = \Illuminate\Support\Str::of($nom)->ascii()->lower()->toString();
        foreach ($photosFamilles as $mot => $fichier) {
            if (str_contains($nom, $mot)) {
                return asset('images/familles/'.$fichier.'.jpg');
            }
        }

        return null;
    };
    $vedette = $premium->first();
    $photoVedette = $vedette?->photos->first();
@endphp

@section('contenu')
    <div class="conteneur">
        <section class="hero">
            <div class="hero-texte-bloc">
                <p class="hero-surtitre">Location d'instruments entre particuliers</p>
                <h1 class="hero-titre">Chaque instrument mérite d'être joué.</h1>
                <p class="hero-texte muet">
                    Un violon pour un concert, un oud pour un mariage, une sono pour une soirée.
                    Louez près de chez vous, au jour près.
                </p>
                @if (! auth()->user()?->estAdmin())
                    <a class="bouton" href="{{ url('/Objets/ajouter') }}">Proposer un instrument</a>
                @endif
            </div>
            <div class="hero-photo">
                <img src="{{ $photoVedette ? url('/Photos/'.$photoVedette->id) : asset('images/violon.webp') }}" alt="">
                @if ($vedette)
                    <div class="hero-etiquette">
                        <div>
                            <h3>{{ $vedette->titre }}</h3>
                            <p class="muet petit">{{ $vedette->ville }} · {{ $vedette->partenaire?->surnom }}</p>
                        </div>
                        <div class="hero-etiquette-prix">
                            <p class="badge-premium">Premium</p>
                            <p><strong>{{ number_format((float) $vedette->prix_jour, 0, ',', ' ') }} DH</strong> <span class="muet">/ jour</span></p>
                        </div>
                    </div>
                @endif
            </div>
        </section>

        @if ($errors->any())
            <p class="message-erreur" role="alert">{{ $errors->first() }}</p>
        @endif

        {{-- Barre de recherche : famille, ville, dates (EF-12) --}}
        <form class="barre-recherche" method="get" action="{{ url('/Recherche') }}">
            <div class="barre-champ">
                <label for="categorie">Famille</label>
                <select id="categorie" name="categorie">
                    <option value="">Toutes</option>
                    @foreach ($categories as $categorie)
                        <option value="{{ $categorie->id }}" @selected(old('categorie') == $categorie->id)>{{ $categorie->nom }}</option>
                    @endforeach
                </select>
            </div>
            <div class="barre-champ">
                <label for="ville">Ville</label>
                <input id="ville" name="ville" type="text" placeholder="Ex. Tétouan" maxlength="100" value="{{ old('ville') }}">
            </div>
            <div class="barre-champ">
                <label for="debut">Du</label>
                <input id="debut" name="debut" type="date" min="{{ now()->toDateString() }}" value="{{ old('debut') }}">
            </div>
            <div class="barre-champ">
                <label for="fin">Au</label>
                <input id="fin" name="fin" type="date" min="{{ now()->toDateString() }}" value="{{ old('fin') }}">
            </div>
            <button type="submit" class="bouton bouton-plein">Rechercher</button>
        </form>

        <section class="section">
            <h2>Les familles d'instruments</h2>
            <div class="familles">
                @foreach ($categories as $categorie)
                    <a class="famille" href="{{ url('/Recherche?categorie='.$categorie->id) }}">
                        <div class="famille-photo">
                            @if ($photoFamille($categorie->nom))
                                <img src="{{ $photoFamille($categorie->nom) }}" alt="" loading="lazy">
                            @endif
                        </div>
                        <h3>{{ $categorie->nom }}</h3>
                    </a>
                @endforeach
            </div>
        </section>

        @if ($premium->isNotEmpty())
            <section class="section">
                <div class="section-titre">
                    <h2>À la une</h2>
                    <span class="badge-premium">Annonces premium</span>
                </div>
                <div class="grille-cartes">
                    @foreach ($premium as $objet)
                        <x-carte-objet :objet="$objet" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
