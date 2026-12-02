@extends('layouts.app')

@section('titre', $objet->titre)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/fiche.css') }}">
@endpush

@section('contenu')
    @php
        $peutReserver = ! auth()->check() || auth()->user()->role === 'client';
        $lienReservation = url('/Reservations/reserver/'.$objet->id).($periode ? '?'.http_build_query($periode) : '');
        $lienRetour = url('/Recherche').($periode ? '?'.http_build_query(array_merge(['ville' => $objet->ville], $periode)) : '');
    @endphp

    <div class="conteneur">
        <a class="fiche-retour muet" href="{{ $lienRetour }}">← Retour aux résultats</a>

        <div class="fiche">
            {{-- Photos : la première en grand, les autres en vignettes (1 à 5 photos) --}}
            <div class="fiche-photos">
                @forelse ($objet->photos as $photo)
                    <img class="{{ $loop->first ? 'photo-principale' : 'photo-vignette' }}"
                         src="{{ url('/Photos/'.$photo->id) }}" alt="{{ $objet->titre }}, photo {{ $loop->iteration }}">
                @empty
                    <div class="photo-principale"><span class="photo-vide">Photo à venir</span></div>
                @endforelse
            </div>

            <div class="fiche-infos">
                <p class="fiche-meta muet">
                    @if ($objet->est_premium)<span class="badge-premium">Premium</span> · @endif
                    {{ $objet->categorie?->nom }} · {{ $objet->libelleEtat() }}
                </p>
                <h1>{{ $objet->titre }}</h1>
                @if ($objet->marque)
                    <p class="muet">Marque : {{ $objet->marque }}</p>
                @endif
                <p><x-etoiles :note="$objet->note_objet" :nombre="$objet->nb_avis_objet" /> · {{ $objet->ville }}</p>

                <div class="fiche-prix">
                    <p>
                        <strong class="prix fiche-prix-montant">{{ number_format((float) $objet->prix_jour, 0, ',', ' ') }} DH</strong>
                        <span class="muet">/ jour</span>
                    </p>
                    @if ($jours)
                        <p class="muet">{{ $jours }} {{ $jours > 1 ? 'jours' : 'jour' }} :
                            <strong>{{ number_format((float) $objet->prix_jour * $jours, 0, ',', ' ') }} DH</strong> au total
                        </p>
                    @endif
                    <ul class="fiche-liste muet">
                        <li>Caution : {{ number_format((float) $objet->caution, 0, ',', ' ') }} DH</li>
                        <li>Disponible du {{ $objet->date_debut_dispo->format('d/m/Y') }} au {{ $objet->date_fin_dispo->format('d/m/Y') }}</li>
                        <li>
                            @if ($objet->livraison_possible)
                                Livraison possible ({{ number_format((float) $objet->frais_livraison, 0, ',', ' ') }} DH)
                            @else
                                Retrait sur place uniquement
                            @endif
                        </li>
                    </ul>

                    <div class="fiche-actions">
                        @if ($peutReserver)
                            <a class="bouton bouton-plein" href="{{ $lienReservation }}">Réserver</a>
                            <a class="bouton" href="{{ url('/Messages/'.$objet->id.'/'.$objet->id_partenaire) }}">Contacter</a>
                        @endif
                    </div>
                    @guest
                        <p class="muet fiche-note">La consultation est libre ; la réservation demande une connexion.</p>
                    @endguest
                </div>

                <div class="fiche-proprietaire">
                    <h3>Propriétaire</h3>
                    <p>
                        <a href="{{ url('/Partenaires/'.$objet->id_partenaire) }}"><strong>{{ $objet->partenaire?->surnom }}</strong></a>
                        · <x-etoiles :note="$objet->note_partenaire" />
                    </p>
                </div>
            </div>
        </div>

        <section class="fiche-description">
            <h2>Description</h2>
            <p>{{ $objet->description }}</p>
        </section>

        {{-- Position de l'objet : carte Leaflet (branche feature/carte) --}}
        @if ($objet->latitude !== null && $objet->longitude !== null)
            <section class="fiche-position">
                <h2>Où le trouver</h2>
                <div id="carte-fiche" class="carte carte-fiche" hidden
                     data-latitude="{{ $objet->latitude }}" data-longitude="{{ $objet->longitude }}"
                     data-titre="{{ $objet->titre }}"></div>
                <p class="muet">{{ $objet->ville }}. L'adresse précise est communiquée après confirmation de la réservation.</p>
            </section>
        @endif

        <section class="fiche-avis">
            <h2>Avis</h2>
            @forelse ($avis as $unAvis)
                <article class="avis">
                    <p><strong>{{ $unAvis->auteur?->surnom }}</strong>
                        <x-etoiles :note="$unAvis->note_etat" />
                        <span class="muet">· {{ $unAvis->date_avis->format('d/m/Y') }}</span></p>
                    @if ($unAvis->commentaire)
                        <p>{{ $unAvis->commentaire }}</p>
                    @endif
                </article>
            @empty
                <p class="muet">Aucun avis pour le moment. Les avis sont publiés quand le client et le propriétaire ont répondu.</p>
            @endforelse
        </section>
    </div>
@endsection

@push('scripts')
    @includeIf('partials.carte-scripts')
@endpush
