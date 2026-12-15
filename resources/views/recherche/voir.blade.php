@extends('layouts.app')

@section('titre', $objet->titre)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/fiche.css') }}">
@endpush

@section('contenu')
    @php
        $estMonAnnonce = auth()->check() && auth()->user()->possede($objet);
        $encoreDisponible = $objet->date_fin_dispo->gte(today());
        $peutReserver = $encoreDisponible && (! auth()->check() || (auth()->user()->estMembre() && ! $estMonAnnonce));
        $lienReservation = url('/Reservations/reserver/'.$objet->id).($periode ? '?'.http_build_query($periode) : '');
        $lienRetour = url('/Recherche').($periode ? '?'.http_build_query(array_merge(['ville' => $objet->ville], $periode)) : '');
        $surnom = $objet->partenaire?->surnom;
    @endphp

    <div class="conteneur">
        <p class="fiche-fil petit muet">
            <a href="{{ $lienRetour }}">Instruments</a> / {{ $objet->categorie?->nom }} /
            <span class="fiche-fil-actuel">{{ $objet->titre }}</span>
        </p>

        <div class="fiche">
            {{-- Photos : la première en grand, les autres en vignettes cliquables --}}
            <div class="fiche-photos">
                @forelse ($objet->photos as $photo)
                    @if ($loop->first)
                        <img id="photo-principale" class="photo-principale"
                             src="{{ url('/Photos/'.$photo->id) }}" alt="{{ $objet->titre }}, photo 1">
                    @endif
                    @if ($objet->photos->count() > 1)
                        <button type="button" class="vignette-bouton {{ $loop->first ? 'active' : '' }}"
                                data-src="{{ url('/Photos/'.$photo->id) }}"
                                aria-label="Afficher la photo {{ $loop->iteration }}">
                            <img class="photo-vignette" src="{{ url('/Photos/'.$photo->id) }}" alt="">
                        </button>
                    @endif
                @empty
                    <div class="photo-principale"><span class="photo-vide">Photo à venir</span></div>
                @endforelse
            </div>

            <div class="fiche-infos">
                <p class="petit">
                    @if ($objet->est_premium)<span class="badge-premium"><x-icone nom="etoile" taille="14" /> Premium</span> @endif
                    <span class="muet">· {{ $objet->categorie?->nom }} · {{ $objet->libelleEtat() }}</span>
                </p>
                <h1>{{ $objet->titre }}</h1>
                <p><x-etoiles :note="$objet->note_objet" :nombre="$objet->nb_avis_objet" /> <span class="muet">· {{ $objet->ville }}</span></p>
                <p class="muet fiche-description-courte">{{ $objet->description }}</p>

                <dl class="fiche-liste">
                    @if ($objet->marque)
                        <dt>Marque</dt><dd>{{ $objet->marque }}</dd>
                    @endif
                    <dt>Caution</dt><dd>{{ number_format((float) $objet->caution, 0, ',', ' ') }} DH, rendue au retour</dd>
                    <dt>Disponible</dt><dd>du {{ $objet->date_debut_dispo->format('d/m/Y') }} au {{ $objet->date_fin_dispo->format('d/m/Y') }}</dd>
                    <dt>Livraison</dt>
                    <dd>
                        @if ($objet->livraison_possible)
                            possible, {{ number_format((float) $objet->frais_livraison, 0, ',', ' ') }} DH
                        @else
                            retrait sur place uniquement
                        @endif
                    </dd>
                </dl>

                <div class="fiche-prix">
                    @if ($estMonAnnonce)
                        <span class="badge-mon-annonce">Votre annonce</span>
                    @endif
                    <p>
                        <strong class="fiche-prix-montant">{{ number_format((float) $objet->prix_jour, 0, ',', ' ') }} DH</strong>
                        <span class="muet">/ jour</span>
                    </p>
                    @if ($jours)
                        <p class="petit">{{ $jours }} {{ $jours > 1 ? 'jours' : 'jour' }} × {{ number_format((float) $objet->prix_jour, 0, ',', ' ') }} DH =
                            <strong>{{ number_format((float) $objet->prix_jour * $jours, 0, ',', ' ') }} DH</strong>
                        </p>
                    @endif

                    @if ($peutReserver)
                        <a class="bouton bouton-plein bouton-large" href="{{ $lienReservation }}">Réserver</a>
                    @endif
                    @if (! $estMonAnnonce && ! auth()->user()?->estAdmin())
                        <a class="bouton bouton-large" style="margin-top:8px" href="{{ url('/Messages/'.$objet->id.'/'.$objet->id_partenaire) }}">Poser une question</a>
                    @endif
                    @if (! $encoreDisponible)
                        <p class="muet petit fiche-note">Cette annonce n'est plus disponible à la location.</p>
                    @endif
                    @if ($estMonAnnonce)
                        <a class="bouton bouton-plein bouton-large" href="{{ url('/Objets/modifier/'.$objet->id) }}">Modifier mon annonce</a>
                    @endif
                    @guest
                        <p class="muet petit fiche-note">La consultation est libre ; la réservation demande une connexion.</p>
                    @endguest
                </div>
            </div>
        </div>

        <div class="fiche-bas apparait">
            <a class="fiche-proprietaire" href="{{ url('/Membres/'.$objet->id_partenaire) }}">
                <span class="avatar">{{ mb_strtoupper(mb_substr((string) $surnom, 0, 1)) }}</span>
                <span>
                    <strong class="fiche-proprietaire-nom">{{ $surnom }}</strong><br>
                    Sympathie <x-etoiles :note="$objet->note_partenaire" /><br>
                    <span class="muet petit">Voir le profil →</span>
                </span>
            </a>
            <div>
                <p class="muet petit">{{ $objet->ville }}. L'adresse précise est communiquée après confirmation de la réservation.</p>
                @if ($objet->latitude !== null && $objet->longitude !== null)
                    {{-- S-03 : textContent est utilisé dans carte.js pour afficher data-titre sans injection HTML. --}}
                    <div id="carte-fiche" class="carte-fiche"
                         data-latitude="{{ round((float) $objet->latitude, 2) }}"
                         data-longitude="{{ round((float) $objet->longitude, 2) }}"
                         data-titre="{{ $objet->titre }}" hidden></div>
                @endif
            </div>
        </div>

        <section class="fiche-avis apparait">
            <div class="fiche-avis-entete">
                <h2>Avis</h2>
                <span>État de l'objet <x-etoiles :note="$objet->note_objet" /></span>
                <span>Sympathie du partenaire <x-etoiles :note="$objet->note_partenaire" /></span>
            </div>
            @if ($criteres->isNotEmpty())
                <div class="fiche-avis-entete">
                    @foreach ($criteres as $critere)
                        <span>{{ $critere->nom }} <x-etoiles :note="$critere->moyenne" :nombre="$critere->nombre" /></span>
                    @endforeach
                </div>
            @endif
            <div class="fiche-avis-liste">
                @forelse ($avis as $unAvis)
                    <article class="avis">
                        <p><strong>{{ $unAvis->auteur?->surnom }}</strong>
                            <span class="muet">· {{ $unAvis->date_avis->translatedFormat('F Y') }}</span> ·
                            <x-etoiles :note="$unAvis->note_etat" /></p>
                        @if ($unAvis->commentaire)
                            <p class="muet">« {{ $unAvis->commentaire }} »</p>
                        @endif
                    </article>
                @empty
                    <p class="muet">Aucun avis pour le moment. Les avis sont publiés quand le client et le propriétaire ont répondu.</p>
                @endforelse
            </div>
        </section>
    </div>

    {{-- Barre fixe en bas sur téléphone --}}
    @if ($peutReserver)
        <div class="barre-reservation-mobile">
            <div>
                <strong>{{ number_format((float) $objet->prix_jour, 0, ',', ' ') }} DH</strong>
                <span class="muet petit">/ jour</span>
            </div>
            <a class="bouton bouton-plein" href="{{ $lienReservation }}">Réserver</a>
        </div>
    @endif
@endsection

@push('scripts')
    @includeIf('partials.carte-scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var principale = document.getElementById('photo-principale');
            var vignettes = document.querySelectorAll('.vignette-bouton');
            if (!principale || !vignettes.length) return;

            vignettes.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    vignettes.forEach(function (v) { v.classList.remove('active'); });
                    btn.classList.add('active');
                    principale.style.opacity = '0.35';
                    setTimeout(function () {
                        principale.src = btn.dataset.src;
                        principale.style.opacity = '1';
                    }, 120);
                });
            });
        });
    </script>
@endpush