@extends('layouts.app')

@php
    // le même formulaire sert à publier et à modifier une annonce
    $modification = $objet !== null;
    $valeur = fn ($champ, $defaut = '') => old($champ, $modification ? $objet->$champ : $defaut);
    // prix sans « .00 » (110 au lieu de 110.00)
    $prix = fn ($champ) => old($champ, $modification ? $objet->$champ + 0 : '');
    $date = fn ($champ) => old($champ, $modification ? $objet->$champ?->format('Y-m-d') : '');

    $villesProposees = ['Tétouan', 'Tanger', 'Rabat', 'Casablanca', 'Fès', 'Marrakech'];
    $villeActuelle = trim((string) $valeur('ville', 'Tétouan'));
    $estAutreVille = $villeActuelle !== '' && ! in_array($villeActuelle, $villesProposees, true);
@endphp

@section('titre', $modification ? 'Modifier une annonce' : 'Publier une annonce')

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <link rel="stylesheet" href="{{ asset('css/annonces.css') }}">
@endpush

@section('contenu')
<div class="page-annonce">
    <h1>{{ $modification ? 'Modifier une annonce' : 'Publier une annonce' }}</h1>

    <form method="POST" action="{{ $modification ? url('/Objets/modifier/'.$objet->id) : url('/Objets/ajouter') }}" enctype="multipart/form-data">
        @csrf

        <div class="deux-colonnes">
            {{-- colonne de gauche : l'instrument et les photos --}}
            <div class="colonne">
                <section>
                    <h2>L'instrument</h2>

                    <div class="champ @error('titre') champ-erreur @enderror">
                        <label for="titre">Titre</label>
                        <input type="text" id="titre" name="titre" value="{{ $valeur('titre') }}">
                        @error('titre') <p class="message-erreur">{{ $message }}</p> @enderror
                    </div>

                    <div class="ligne-3">
                        <div class="champ @error('id_categorie') champ-erreur @enderror">
                            <label for="id_categorie">Famille</label>
                            <select id="id_categorie" name="id_categorie">
                                <option value="">Choisir</option>
                                @foreach ($categories as $categorie)
                                    <option value="{{ $categorie->id }}" @selected($valeur('id_categorie') == $categorie->id)>{{ $categorie->nom }}</option>
                                @endforeach
                            </select>
                            @error('id_categorie') <p class="message-erreur">{{ $message }}</p> @enderror
                        </div>
                        <div class="champ @error('marque') champ-erreur @enderror">
                            <label for="marque">Marque</label>
                            <input type="text" id="marque" name="marque" value="{{ $valeur('marque') }}">
                            @error('marque') <p class="message-erreur">{{ $message }}</p> @enderror
                        </div>
                        <div class="champ @error('etat') champ-erreur @enderror">
                            <label for="etat">État</label>
                            <select id="etat" name="etat">
                                <option value="neuf" @selected($valeur('etat') == 'neuf')>Neuf</option>
                                <option value="tres_bon" @selected($valeur('etat', 'tres_bon') == 'tres_bon')>Très bon</option>
                                <option value="bon" @selected($valeur('etat') == 'bon')>Bon</option>
                                <option value="use" @selected($valeur('etat') == 'use')>Usé</option>
                            </select>
                            @error('etat') <p class="message-erreur">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="champ @error('description') champ-erreur @enderror">
                        <label for="description">Description</label>
                        <textarea id="description" name="description">{{ $valeur('description') }}</textarea>
                        @error('description') <p class="message-erreur">{{ $message }}</p> @enderror
                    </div>
                </section>

                <section>
                    <div class="titre-photos">
                        <h2>Les photos</h2>
                        <span class="muet" id="compteur-photos">0 sur 5</span>
                    </div>
                    @if ($modification)
                        <p class="muet petit">Choisissez de nouvelles photos seulement si vous voulez remplacer celles-ci.</p>
                    @endif
                    {{-- photos déjà enregistrées (modification), affichées par ajouter-annonce.js --}}
                    <div class="grille-photos" id="grille-photos"
                         data-photos="{{ $modification ? $objet->photos->map(fn ($p) => url('/Photos/'.$p->id))->implode(' ') : '' }}">
                        <label class="case-photo case-ajout" for="photos">+</label>
                    </div>
                    <input type="file" id="photos" name="photos[]" accept=".jpg,.jpeg,.png,.webp" multiple hidden>
                    @error('photos') <p class="message-erreur">{{ $message }}</p> @enderror
                    @foreach ($errors->get('photos.*') as $messages)
                        <p class="message-erreur">{{ $messages[0] }}</p>
                    @endforeach
                </section>
            </div>

            {{-- colonne de droite : prix, dates et remise --}}
            <div class="colonne">
                <section>
                    <h2>Le prix et les dates</h2>

                    <div class="ligne-2">
                        <div class="champ @error('prix_jour') champ-erreur @enderror">
                            <label for="prix_jour">Prix par jour</label>
                            <div class="avec-unite">
                                <input type="number" id="prix_jour" name="prix_jour" value="{{ $prix('prix_jour') }}" min="1" step="0.01">
                                <span>DH</span>
                            </div>
                            @error('prix_jour') <p class="message-erreur">{{ $message }}</p> @enderror
                        </div>
                        <div class="champ @error('caution') champ-erreur @enderror">
                            <label for="caution">Caution</label>
                            <div class="avec-unite">
                                <input type="number" id="caution" name="caution" value="{{ $prix('caution') }}" min="0" step="0.01">
                                <span>DH</span>
                            </div>
                            @error('caution') <p class="message-erreur">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="ligne-2">
                        <div class="champ @error('date_debut_dispo') champ-erreur @enderror">
                            <label for="date_debut_dispo">Disponible du</label>
                            <input type="date" id="date_debut_dispo" name="date_debut_dispo" value="{{ $date('date_debut_dispo') }}">
                            @error('date_debut_dispo') <p class="message-erreur">{{ $message }}</p> @enderror
                        </div>
                        <div class="champ @error('date_fin_dispo') champ-erreur @enderror">
                            <label for="date_fin_dispo">Au</label>
                            <input type="date" id="date_fin_dispo" name="date_fin_dispo" value="{{ $date('date_fin_dispo') }}">
                            @error('date_fin_dispo') <p class="message-erreur">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </section>

                <section>
                    <h2>La remise</h2>

                    <div class="ligne-2 aligne-bas">
                        <label class="interrupteur">
                            <span>Livraison possible</span>
                            <input type="checkbox" name="livraison_possible" value="1" @checked($valeur('livraison_possible'))>
                        </label>
                        <div class="champ @error('frais_livraison') champ-erreur @enderror">
                            <label for="frais_livraison">Frais de livraison</label>
                            <div class="avec-unite">
                                <input type="number" id="frais_livraison" name="frais_livraison" value="{{ $prix('frais_livraison') }}" min="0" step="0.01">
                                <span>DH</span>
                            </div>
                            @error('frais_livraison') <p class="message-erreur">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="ligne-2">
                        <div class="champ @error('ville') champ-erreur @enderror">
                            <label for="choix-ville">Ville</label>
                            <select id="choix-ville">
                                @foreach ($villesProposees as $ville)
                                    <option value="{{ $ville }}" @selected(! $estAutreVille && $villeActuelle === $ville)>{{ $ville }}</option>
                                @endforeach
                                <option value="__autre__" @selected($estAutreVille)>Autre…</option>
                            </select>
                            <input type="text"
                                   id="ville"
                                   name="ville"
                                   list="villes-maroc"
                                   value="{{ $villeActuelle ?: 'Tétouan' }}"
                                   placeholder="Tapez une ville (ex. Agadir)"
                                   autocomplete="off"
                                   style="margin-top: 8px; {{ $estAutreVille ? '' : 'display: none;' }}">
                            <datalist id="villes-maroc">
                                <option value="Tétouan">
                                <option value="Tanger">
                                <option value="Rabat">
                                <option value="Casablanca">
                                <option value="Fès">
                                <option value="Marrakech">
                                <option value="Agadir">
                                <option value="Meknès">
                                <option value="Oujda">
                                <option value="Kénitra">
                                <option value="Martil">
                                <option value="M'diq">
                                <option value="Fnideq">
                                <option value="Chefchaouen">
                                <option value="Larache">
                                <option value="Al Hoceïma">
                                <option value="Nador">
                                <option value="Mohammédia">
                                <option value="El Jadida">
                                <option value="Safi">
                                <option value="Essaouira">
                                <option value="Béni Mellal">
                                <option value="Ouarzazate">
                                <option value="Laâyoune">
                                <option value="Dakhla">
                            </datalist>
                            @error('ville') <p class="message-erreur">{{ $message }}</p> @enderror
                        </div>
                        <div class="champ @error('quartier') champ-erreur @enderror">
                            <label for="quartier">Quartier</label>
                            <input type="text" id="quartier" name="quartier" value="{{ $valeur('quartier') }}">
                            @error('quartier') <p class="message-erreur">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    {{-- un clic sur la carte place l'instrument (latitude / longitude) --}}
                    <div id="carte" class="carte"></div>
                    <input type="hidden" id="latitude" name="latitude" value="{{ $valeur('latitude') }}">
                    <input type="hidden" id="longitude" name="longitude" value="{{ $valeur('longitude') }}">
                </section>
            </div>
        </div>

        <div class="bas-formulaire">
            <a href="{{ url('/Objets/mesAnnonces') }}" class="lien-souligne">Annuler</a>
            <button type="submit" class="bouton-noir">{{ $modification ? 'Enregistrer les modifications' : 'Publier l\'annonce' }}</button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="{{ asset('js/ajouter-annonce.js') }}"></script>
@endpush