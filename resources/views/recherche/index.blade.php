@extends('layouts.app')

@section('titre', 'Recherche')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/recherche.css') }}">
@endpush

@section('contenu')
    <div class="conteneur">
        {{-- Un seul formulaire : barre de recherche + tiroir filtres ; recherche.js le soumet en AJAX --}}
        <form id="form-recherche" class="recherche-formulaire" method="get" action="{{ url('/Recherche') }}"
              data-url-filtrer="{{ url('/Recherche/filtrer') }}" novalidate>
            <div class="barre-recherche">
                <div class="barre-champ">
                    <label for="categorie">Famille</label>
                    <select id="categorie" name="categorie">
                        <option value="">Toutes</option>
                        @foreach ($categories as $categorie)
                            <option value="{{ $categorie->id }}" @selected(request('categorie') == $categorie->id)>{{ $categorie->nom }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="barre-champ">
                    <label for="ville">Ville</label>
                    <input id="ville" name="ville" type="text" list="villes-maroc" value="{{ request('ville') }}" placeholder="Tapez ou cliquez sur la carte" maxlength="100">
                </div>
                <div class="barre-champ">
                    <label for="debut">Du</label>
                    <input id="debut" name="debut" type="date" value="{{ request('debut') }}" min="{{ now()->toDateString() }}">
                </div>
                <div class="barre-champ">
                    <label for="fin">Au</label>
                    <input id="fin" name="fin" type="date" value="{{ request('fin') }}" min="{{ now()->toDateString() }}">
                </div>
                <div class="barre-actions">
                    <button type="submit" class="bouton bouton-plein">Rechercher</button>
                    <button type="button" class="bouton bouton-filtres-mobile" id="bouton-filtres" aria-expanded="false" aria-controls="panneau-filtres">
                        <x-icone nom="filtre" taille="16" /> Filtres <span id="badge-filtres"></span>
                    </button>
                </div>
            </div>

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

            <p class="message-erreur" id="erreur-dates" role="alert"></p>

            <div class="panneau-filtres" id="panneau-filtres">
                <div class="panneau-filtres-entete">
                    <strong>Affiner la recherche</strong>
                    <button type="button" class="lien-bouton" id="fermer-filtres" aria-label="Fermer les filtres">
                        <x-icone nom="fermer" taille="20" />
                    </button>
                </div>
                <div class="filtres">
                    <label class="filtre">Prix min (DH)
                        <input name="prixMin" type="number" min="0" step="1" value="{{ request('prixMin') }}">
                    </label>
                    <label class="filtre">Prix max (DH)
                        <input name="prixMax" type="number" min="0" step="1" value="{{ request('prixMax') }}">
                    </label>
                    <label class="filtre">Note du partenaire
                        <select name="notePartenaireMin">
                            <option value="">Toutes</option>
                            <option value="3" @selected(request('notePartenaireMin') == 3)>★ 3 et plus</option>
                            <option value="4" @selected(request('notePartenaireMin') == 4)>★ 4 et plus</option>
                            <option value="4.5" @selected(request('notePartenaireMin') == 4.5)>★ 4,5 et plus</option>
                        </select>
                    </label>
                    <label class="filtre">Note de l'objet
                        <select name="noteObjetMin">
                            <option value="">Toutes</option>
                            <option value="3" @selected(request('noteObjetMin') == 3)>★ 3 et plus</option>
                            <option value="4" @selected(request('noteObjetMin') == 4)>★ 4 et plus</option>
                            <option value="4.5" @selected(request('noteObjetMin') == 4.5)>★ 4,5 et plus</option>
                        </select>
                    </label>
                    <label class="filtre filtre-case">
                        <input name="livraison" type="checkbox" value="1" @checked(request('livraison'))>
                        Livraison possible
                    </label>
                    <label class="filtre">Trier par
                        <select name="tri">
                            <option value="prix_asc" @selected(request('tri', 'prix_asc') === 'prix_asc')>Prix croissant</option>
                            <option value="prix_desc" @selected(request('tri') === 'prix_desc')>Prix décroissant</option>
                            <option value="note" @selected(request('tri') === 'note')>Meilleure note</option>
                        </select>
                    </label>
                </div>
            </div>

            <input type="hidden" name="page" id="champ-page" value="1">
        </form>

        <div class="resultats">
            <section class="resultats-liste" aria-live="polite">
                <p class="resultats-compteur" id="compteur">Chargement…</p>
                <p class="message-erreur" id="erreur-recherche" role="alert"></p>
                <div id="liste-resultats"></div>
                <nav class="pagination" id="pagination" aria-label="Pagination des résultats"></nav>
            </section>

            <aside class="resultats-carte" id="zone-carte" aria-label="Carte des résultats" hidden>
                <div id="carte" class="carte"></div>
                <p class="carte-aide muet petit">Astuce : cliquez sur une ville sur la carte pour filtrer directement.</p>
            </aside>
        </div>
    </div>
@endsection

@push('scripts')
    @includeIf('partials.carte-scripts')
    <script src="{{ asset('js/recherche.js') }}"></script>
@endpush