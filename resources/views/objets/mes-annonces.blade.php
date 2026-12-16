@extends('layouts.app')

@section('titre', 'Mes annonces')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/annonces.css') }}">
@endpush

@section('contenu')
<div class="page-annonce">
    <div class="entete-page">
        <h1>Mes annonces</h1>
        <div class="entete-actions">
            <div class="onglets">
                <a href="{{ url('/Objets/mesAnnonces') }}" @class(['onglet', 'actif' => $onglet === 'actives'])>Actives ({{ $nbActives }})</a>
                <a href="{{ url('/Objets/mesAnnonces?onglet=archivees') }}" @class(['onglet', 'actif' => $onglet === 'archivees'])>Archivées ({{ $nbArchivees }})</a>
            </div>
            <a href="{{ url('/Objets/ajouter') }}" class="btn btn-petit">
                <svg class="icone" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
                Publier une annonce
            </a>
        </div>
    </div>

    @if ($objets->isEmpty())
        <p class="muet">Aucune annonce ici pour le moment.</p>
    @else
        <div class="grille-annonces">
            @foreach ($objets as $objet)
                @php
                    // option premium en cours (date de fin pas encore passée)
                    $premium = $objet->premiums
                        ->where('actif', true)
                        ->filter(fn ($p) => $p->date_fin->gte(today()))
                        ->sortByDesc('date_fin')
                        ->first();
                    $note = $notes[$objet->id] ?? null;
                @endphp
                <article class="carte-annonce">
                    <div class="photo">
                        @if ($objet->photos->isNotEmpty())
                            {{-- une annonce en ligne s'ouvre au clic (archivée ou retirée : pas de page) --}}
                            @if ($objet->statut === 'active')
                                <a href="{{ route('annonces.voir', $objet) }}" style="display: block; height: 100%;">
                                    <img src="{{ url('/Photos/'.$objet->photos->first()->id) }}" alt="{{ $objet->titre }}">
                                </a>
                            @else
                                <img src="{{ url('/Photos/'.$objet->photos->first()->id) }}" alt="{{ $objet->titre }}">
                            @endif
                        @endif
                    </div>
                    <div class="infos">
                        <div class="ligne-titre">
                            <h3>
                                @if ($objet->statut === 'active')
                                    <a href="{{ route('annonces.voir', $objet) }}" style="color: inherit; text-decoration: none;">{{ $objet->titre }}</a>
                                @else
                                    {{ $objet->titre }}
                                @endif
                            </h3>
                            @if ($note)
                                <span class="note"><span class="etoile">★</span> {{ number_format($note, 1, ',', '') }}</span>
                            @endif
                        </div>
                        <p><strong>{{ number_format($objet->prix_jour, 0, ',', ' ') }} DH</strong> <span class="muet">/ jour</span></p>
                        <p class="ligne-premium">
                            @if ($premium)
                                <span class="texte-premium">★ Premium jusqu'au {{ $premium->date_fin->format('d/m/Y') }}</span>
                            @elseif ($objet->demandePremiumEnAttente)
                                <span class="muet petit">Demande premium en attente</span>
                            @else
                                <span class="muet petit">Sans option premium</span>
                            @endif
                        </p>

                        @if ($objet->statut === 'retiree')
                            <p class="petit statut-retiree">Retirée par l'administration</p>
                        @endif

                        @if ($objet->statut === 'en_attente')
                            <p class="petit statut-attente">En attente de validation</p>
                            <div class="boutons">
                                <a href="{{ url('/Objets/modifier/'.$objet->id) }}" class="btn btn-petit btn-blanc">Modifier</a>
                            </div>
                        @endif

                        @if ($objet->statut === 'refusee')
                            <p class="petit statut-retiree">Refusée par l'administration</p>
                            <div class="boutons">
                                <a href="{{ url('/Objets/modifier/'.$objet->id) }}" class="btn btn-petit">Corriger</a>
                            </div>
                        @endif

                        @if ($objet->statut === 'archivee')
                            <div class="boutons">
                                <form method="POST" action="{{ url('/Objets/republier/'.$objet->id) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-petit">Republier</button>
                                </form>
                            </div>
                        @endif

                        @if ($objet->statut === 'active')
                            <div class="boutons">
                                <a href="{{ url('/Objets/premium/'.$objet->id) }}" class="btn btn-petit btn-or">{{ $premium ? 'Prolonger' : 'Premium' }}</a>
                                <a href="{{ url('/Objets/modifier/'.$objet->id) }}" class="btn btn-petit btn-blanc">Modifier</a>
                                <form method="POST" action="{{ url('/Objets/archiver/'.$objet->id) }}"
                                      onsubmit="return confirm('Archiver cette annonce ? Elle ne sera plus visible dans la recherche.')">
                                    @csrf
                                    <button type="submit" class="btn btn-petit btn-blanc">Archiver</button>
                                </form>
                            </div>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</div>
@endsection
