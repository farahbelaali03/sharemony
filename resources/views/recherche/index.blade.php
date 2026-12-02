@extends('layouts.app')

@section('titre', 'Recherche')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/recherche.css') }}">
@endpush

@section('contenu')
    <div class="conteneur">
        {{-- Un seul formulaire : barre de recherche + filtres ; recherche.js le soumet en AJAX --}}
        <form id="form-recherche" class="recherche-formulaire" method="get" action="{{ url('/Recherche') }}"
              data-url-filtrer="{{ url('/Recherche/filtrer') }}" novalidate>
            <div class="barre-recherche">
                <div class="barre-champ">
                    <label for="ville">Ville</label>
                    <input id="ville" name="ville" type="text" value="{{ request('ville') }}" placeholder="Ex. Tétouan" maxlength="100">
                </div>
                <div class="barre-champ">
                    <label for="debut">Du</label>
                    <input id="debut" name="debut" type="date" value="{{ request('debut') }}" min="{{ now()->toDateString() }}">
                </div>
                <div class="barre-champ">
                    <label for="fin">Au</label>
                    <input id="fin" name="fin" type="date" value="{{ request('fin') }}" min="{{ now()->toDateString() }}">
                </div>
                <div class="barre-champ">
                    <label for="categorie">Famille</label>
                    <select id="categorie" name="categorie">
                        <option value="">Toutes</option>
                        @foreach ($categories as $categorie)
                            <option value="{{ $categorie->id }}" @selected(request('categorie') == $categorie->id)>{{ $categorie->nom }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="bouton bouton-plein">Mettre à jour</button>
            </div>

            <p class="message-erreur" id="erreur-dates" role="alert"></p>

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

            <input type="hidden" name="page" id="champ-page" value="1">
        </form>

        <div class="resultats">
            <section class="resultats-liste" aria-live="polite">
                <p class="resultats-compteur" id="compteur">Chargement…</p>
                <p class="message-erreur" id="erreur-recherche" role="alert"></p>
                <div id="liste-resultats"></div>
                <nav class="pagination" id="pagination" aria-label="Pagination des résultats"></nav>
            </section>

            {{-- La carte est gérée par la branche feature/carte (carte.js) --}}
            <aside class="resultats-carte" id="zone-carte" hidden>
                <div id="carte" class="carte" role="region" aria-label="Carte des résultats"></div>
            </aside>
        </div>
    </div>
@endsection

@push('scripts')
    @includeIf('partials.carte-scripts')
    <script src="{{ asset('js/recherche.js') }}"></script>
@endpush
