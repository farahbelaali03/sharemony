@extends('layouts.app')

@section('titre', 'Alertes')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/alertes.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/alertes.js') }}" defer></script>
@endpush

@php
    // même photo de famille que sur l'accueil
    $photosFamilles = ['cord' => 'violoncelle', 'vent' => 'clarinette', 'percu' => 'caisse-claire', 'clavier' => 'touches', 'tradi' => 'qanoun', 'sono' => 'micro'];
    $photoFamille = function (?string $nom) use ($photosFamilles) {
        $nom = \Illuminate\Support\Str::of((string) $nom)->ascii()->lower()->toString();
        foreach ($photosFamilles as $mot => $fichier) {
            if ($nom !== '' && str_contains($nom, $mot)) {
                return asset('images/familles/'.$fichier.'.jpg');
            }
        }

        return asset('images/violon.webp');
    };

    // liste des villes du formulaire, comme sur « Publier » : les villes principales, puis « Autre… » pour en taper une autre
    $villesPrincipales = ['Tétouan', 'Tanger', 'Rabat', 'Casablanca', 'Fès', 'Marrakech'];
    $villeSaisie = trim((string) old('ville'));
    $estAutreVille = $villeSaisie !== '' && ! in_array($villeSaisie, $villesPrincipales, true);
@endphp

@section('contenu')
{{-- Maquette 22 : abonnements aux alertes par famille et par ville (EF-19) --}}
<div class="conteneur alertes">
    <h1>Alertes</h1>
    <p class="muet alertes-intro">Recevez une notification et un email dès qu'une annonce de votre famille ou de votre ville est publiée ou modifiée.</p>

    <div class="alertes-grille">
        <section aria-labelledby="titre-abonnements">
            <h2 id="titre-abonnements">Mes abonnements</h2>

            @if ($abonnements->isEmpty())
                <div class="card alertes-vide">
                    <p>Vous n'avez pas encore d'alerte.</p>
                    <p class="muet petit">Choisissez une famille, une ville, ou les deux, puis cliquez sur « M'abonner ».</p>
                </div>
            @else
                <ul class="card alertes-liste">
                    @foreach ($abonnements as $abonnement)
                        @php($nb = $abonnement->nbNouvellesAnnonces())
                        <li class="alerte-ligne">
                            <div class="alerte-photo">
                                <img src="{{ $photoFamille($abonnement->categorie?->nom) }}" alt="" loading="lazy">
                            </div>
                            <div class="alerte-texte">
                                <h3>
                                    <a href="{{ url('/Recherche?'.http_build_query(array_filter(['categorie' => $abonnement->id_categorie, 'ville' => $abonnement->ville]))) }}">
                                        {{ $abonnement->categorie?->nom ?? 'Toutes les familles' }}
                                    </a>
                                    <span class="muet">· {{ $abonnement->ville ?? 'Toutes les villes' }}</span>
                                </h3>
                                <p class="muet petit">
                                    @if ($nb === 0)
                                        Aucune nouveauté pour l'instant
                                    @else
                                        {{ $nb }} {{ $nb > 1 ? 'nouvelles annonces' : 'nouvelle annonce' }} ce mois-ci
                                    @endif
                                </p>
                            </div>
                            <form method="POST" action="{{ url('/Abonnements/supprimer/'.$abonnement->id) }}">
                                @csrf
                                <button type="submit" class="bouton bouton-petit"
                                        aria-label="Se désabonner de l'alerte {{ $abonnement->libelle() }}">Se désabonner</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section aria-labelledby="titre-nouvelle">
            <h2 id="titre-nouvelle">Nouvelle alerte</h2>

            <form method="POST" action="{{ url('/Abonnements') }}" class="alertes-formulaire" novalidate>
                @csrf
                <div @class(['champ', 'champ-erreur' => $errors->has('id_categorie')])>
                    <label for="id_categorie">Famille</label>
                    <select id="id_categorie" name="id_categorie"
                            @error('id_categorie') aria-invalid="true" aria-describedby="erreur-famille" @enderror>
                        <option value="">Toutes les familles</option>
                        @foreach ($categories as $categorie)
                            <option value="{{ $categorie->id }}" @selected(old('id_categorie') == $categorie->id)>{{ $categorie->nom }}</option>
                        @endforeach
                    </select>
                    @error('id_categorie')
                        <p class="message-erreur" id="erreur-famille">{{ $message }}</p>
                    @enderror
                </div>

                <div @class(['champ', 'champ-erreur' => $errors->has('ville')])>
                    <label for="choix-ville">Ville</label>
                    <select id="choix-ville">
                        <option value="">Toutes les villes</option>
                        @foreach ($villesPrincipales as $ville)
                            <option value="{{ $ville }}" @selected(! $estAutreVille && $villeSaisie === $ville)>{{ $ville }}</option>
                        @endforeach
                        <option value="__autre__" @selected($estAutreVille)>Autre…</option>
                    </select>
                    <input type="text" id="ville" name="ville" list="villes" maxlength="100" autocomplete="off"
                           aria-label="Autre ville" placeholder="Tapez une ville (ex. Agadir)" value="{{ $villeSaisie }}"
                           style="margin-top: 8px; {{ $estAutreVille ? '' : 'display: none;' }}"
                           @error('ville') aria-invalid="true" aria-describedby="erreur-ville" @enderror>
                    <datalist id="villes">
                        @foreach ($villes as $ville)
                            <option value="{{ $ville }}"></option>
                        @endforeach
                    </datalist>
                    @error('ville')
                        <p class="message-erreur" id="erreur-ville">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="bouton bouton-plein bouton-large">M'abonner</button>
            </form>
        </section>
    </div>
</div>
@endsection
