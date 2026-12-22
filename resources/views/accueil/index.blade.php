@extends('layouts.app')

@section('titre', 'Accueil')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/accueil-royal.css') }}">
@endpush

@php
    $photosFamilles = [
        'cord' => 'violoncelle',
        'vent' => 'clarinette',
        'percu' => 'caisse-claire',
        'clavier' => 'touches',
        'tradi' => 'qanoun',
        'sono' => 'micro',
    ];
    $photoFamille = function (string $nom) use ($photosFamilles) {
        $nom = \Illuminate\Support\Str::of($nom)->ascii()->lower()->toString();
        foreach ($photosFamilles as $mot => $fichier) {
            if (str_contains($nom, $mot)) {
                return asset('images/familles/'.$fichier.'.jpg');
            }
        }
        return null;
    };
@endphp

@section('contenu')
    {{-- ÉCRAN 1 : Salon Royal Bordeaux (plein écran) --}}
    <section class="palais-hero" style="background-image: url('{{ asset('images/hero-palais.jpg') }}')">
        <div class="palais-voile" aria-hidden="true"></div>

        <div class="conteneur palais-interieur">
            <div class="palais-contenu">
                <p class="palais-surtitre">Maison de location d'instruments entre particuliers</p>

                <h1 class="palais-titre">
                    Chaque instrument mérite
                    <span class="palais-script">d'être joué.</span>
                </h1>

                <div class="palais-ornement" aria-hidden="true">
                    <span></span><small>◆</small><span></span>
                </div>

                <p class="palais-texte">
                    Un violon pour un concert, un oud pour une soirée, un piano pour un instant rare.
                    Découvrez des pièces choisies près de chez vous, au jour près.
                </p>

                <div class="palais-actions">
                    <a class="palais-bouton palais-bouton-or" href="{{ url('/Recherche') }}">
                        Découvrir la collection
                    </a>
                    @if (! auth()->user()?->estAdmin())
                        <a class="palais-bouton palais-bouton-contour" href="{{ url('/Objets/ajouter') }}">
                            Proposer un instrument
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- ÉCRAN 2 : Les Familles d'instruments (Crème Parchemin) --}}
    <section id="familles" class="ecran-section ecran-creme">
        <div class="conteneur">
            <div class="ecran-entete">
                <p class="ecran-surtitre">Le conservatoire</p>
                <h2 class="ecran-titre">Les familles <span class="accent-script">d'instruments</span></h2>
                <div class="ecran-ornement" aria-hidden="true"><span></span><small>◆</small><span></span></div>
            </div>

            <div class="familles-royales">
                @foreach ($categories as $categorie)
                    <a class="famille-royale" href="{{ url('/Recherche?categorie='.$categorie->id) }}">
                        <div class="famille-royale-cadre">
                            @if ($photoFamille($categorie->nom))
                                <img src="{{ $photoFamille($categorie->nom) }}" alt="{{ $categorie->nom }}" loading="lazy">
                            @endif
                        </div>
                        <h3>{{ $categorie->nom }}</h3>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ÉCRAN 3 : À la une / Annonces Premium (Velours Bordeaux) --}}
    @if ($premium->isNotEmpty())
        <section id="a-la-une" class="ecran-section ecran-bordeaux">
            <div class="conteneur">
                <div class="ecran-entete">
                    <p class="ecran-surtitre ecran-surtitre-or">★ Sélection du moment</p>
                    <h2 class="ecran-titre ecran-titre-clair">À la <span class="accent-script">une</span></h2>
                    <div class="ecran-ornement ecran-ornement-or" aria-hidden="true"><span></span><small>◆</small><span></span></div>
                </div>

                <div class="grille-premium">
                    @foreach ($premium as $objet)
                        <x-carte-objet :objet="$objet" />
                    @endforeach
                </div>

                <div class="ecran-pied-action">
                    <a class="palais-bouton palais-bouton-contour" href="{{ url('/Recherche') }}">
                        Voir toute la collection
                    </a>
                </div>
            </div>
        </section>
    @endif
@endsection