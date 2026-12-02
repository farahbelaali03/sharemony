@extends('layouts.app')

@section('titre', 'Accueil')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/recherche.css') }}">
@endpush

@section('contenu')
    <section class="hero">
        <div class="conteneur">
            <p class="hero-surtitre">Location d'instruments entre musiciens</p>
            <h1 class="hero-titre">L'instrument juste,<br>le temps qu'il faut.</h1>
            <p class="hero-texte muet">
                Violons, ouds, darboukas, pianos… prêtés par des musiciens de votre ville,
                pour un concert, un mariage ou un essai.
            </p>

            {{-- Barre de recherche : ville + dates + famille (EF-12) --}}
            <form class="barre-recherche" method="get" action="{{ url('/Recherche') }}">
                <div class="barre-champ">
                    <label for="ville">Ville</label>
                    <input id="ville" name="ville" type="text" placeholder="Ex. Tétouan" maxlength="100">
                </div>
                <div class="barre-champ">
                    <label for="debut">Du</label>
                    <input id="debut" name="debut" type="date" min="{{ now()->toDateString() }}">
                </div>
                <div class="barre-champ">
                    <label for="fin">Au</label>
                    <input id="fin" name="fin" type="date" min="{{ now()->toDateString() }}">
                </div>
                <div class="barre-champ">
                    <label for="categorie">Famille</label>
                    <select id="categorie" name="categorie">
                        <option value="">Toutes</option>
                        @foreach ($categories as $categorie)
                            <option value="{{ $categorie->id }}">{{ $categorie->nom }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="bouton bouton-plein">Rechercher</button>
            </form>
        </div>
    </section>

    <section class="conteneur section">
        <h2>Explorer par famille</h2>
        <div class="familles">
            @foreach ($categories as $categorie)
                <a class="famille" href="{{ url('/Recherche?categorie='.$categorie->id) }}">
                    <strong>{{ $categorie->nom }}</strong>
                    <span class="muet">{{ $categorie->objets_count }}</span>
                </a>
            @endforeach
        </div>
    </section>

    @if ($premium->isNotEmpty())
        <section class="conteneur section">
            <p class="badge-premium">Premium</p>
            <h2>À la une cette semaine</h2>
            <div class="grille-cartes">
                @foreach ($premium as $objet)
                    <x-carte-objet :objet="$objet" />
                @endforeach
            </div>
        </section>
    @endif

    <section class="conteneur section" id="comment-ca-marche">
        <h2>Comment ça marche</h2>
        <div class="etapes">
            <div class="etape">
                <h3>1. Rechercher</h3>
                <p class="muet">Indiquez la ville, les dates et la famille : seuls les objets libres sur toute la période s'affichent.</p>
            </div>
            <div class="etape">
                <h3>2. Réserver</h3>
                <p class="muet">Connectez-vous pour réserver ; le propriétaire accepte ou refuse votre demande.</p>
            </div>
            <div class="etape">
                <h3>3. Louer et évaluer</h3>
                <p class="muet">Après la location, chacun note l'autre : les avis sont publiés une fois les deux reçus.</p>
            </div>
        </div>
    </section>
@endsection
