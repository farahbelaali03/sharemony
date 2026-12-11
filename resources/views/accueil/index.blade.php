@extends('layouts.app')

@section('titre', 'Accueil')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/recherche.css') }}">
@endpush

@php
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
                <div class="hero-actions">
                    <a class="bouton bouton-plein" href="{{ url('/Recherche') }}">Rechercher un instrument</a>
                    @if (! auth()->user()?->estAdmin())
                        <a class="bouton" href="{{ url('/Objets/ajouter') }}">Proposer un instrument</a>
                    @endif
                </div>
            </div>
            <div class="hero-photo">
                <img src="{{ $photoVedette ? url('/Photos/'.$photoVedette->id) : asset('images/violon.webp') }}" alt="">
                @if ($vedette)
                    <a class="hero-etiquette" href="{{ url('/Annonces/'.$vedette->id) }}">
                        <div>
                            <h3>{{ $vedette->titre }}</h3>
                            <p class="muet petit">{{ $vedette->ville }} · {{ $vedette->partenaire?->surnom }}</p>
                        </div>
                        <div class="hero-etiquette-prix">
                            <p class="badge-premium"><x-icone nom="etoile" taille="14" /> Premium</p>
                            <p><strong>{{ number_format((float) $vedette->prix_jour, 0, ',', ' ') }} DH</strong> <span class="muet">/ jour</span></p>
                        </div>
                    </a>
                @endif
            </div>
        </section>

        @if ($errors->any())
            <p class="message-erreur" role="alert">{{ $errors->first() }}</p>
        @endif

        {{-- Barre de recherche remontée directement sous le haut de page (EF-12) --}}
        <form id="barre-recherche" class="barre-recherche barre-recherche-accueil" method="get" action="{{ url('/Recherche') }}">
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
                <input id="ville" name="ville" type="text" list="villes-maroc" placeholder="Tapez une ville (ex. Tétouan)" maxlength="100" value="{{ old('ville') }}">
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

        <datalist id="villes-maroc">
            <option value="Tétouan">
            <option value="Tanger">
            <option value="Rabat">
            <option value="Casablanca">
            <option value="Marrakech">
            <option value="Fès">
            <option value="Agadir">
            <option value="Meknès">
            <option value="Oujda">
            <option value="Kénitra">
            <option value="Chefchaouen">
            <option value="Al Hoceïma">
        </datalist>

        <section id="familles" class="section apparait">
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
            <section id="a-la-une" class="section apparait">
                <div class="section-titre">
                    <h2>À la une</h2>
                    <span class="badge-premium"><x-icone nom="etoile" taille="14" /> Annonces premium</span>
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