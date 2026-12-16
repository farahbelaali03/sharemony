@extends('layouts.app')

@section('titre', 'Annonces')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
@endpush

@section('contenu')
@php
    $libelles = ['en_attente' => 'En attente', 'active' => 'En ligne', 'refusee' => 'Refusée', 'archivee' => 'Archivée', 'retiree' => 'Retirée'];
@endphp
<div class="conteneur page-admin">
    <h1>Annonces</h1>
    <p class="muet">Une nouvelle annonce est en attente jusqu'à votre validation. Une annonce refusée ou retirée n'apparaît pas dans la recherche ; son propriétaire la retrouve dans ses annonces archivées.</p>

    @include('admin._onglets')

    <form method="GET" action="{{ url('/Admin/objets') }}" class="admin-filtres">
        <input type="search" name="titre" class="entree" placeholder="Rechercher par titre"
               value="{{ $titre }}" aria-label="Rechercher par titre">
        <select name="statut" class="entree" aria-label="Filtrer par statut">
            <option value="">Tous les statuts</option>
            @foreach ($libelles as $valeur => $libelle)
                <option value="{{ $valeur }}" @selected($statut === $valeur)>{{ $libelle }}</option>
            @endforeach
        </select>
        <button type="submit" class="bouton bouton-petit">Filtrer</button>
    </form>

    @error('raison')
        <x-alerte type="erreur">{{ $message }}</x-alerte>
    @enderror

    <div class="admin-defile">
        <table class="admin-tableau">
            <thead>
                <tr>
                    <th>Titre</th>
                    <th>Catégorie</th>
                    <th>Propriétaire</th>
                    <th>Ville</th>
                    <th>Statut</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($objets as $objet)
                    <tr>
                        <td>
                            @if (in_array($objet->statut, ['active', 'en_attente']))
                                <a href="{{ url('/Annonces/'.$objet->id) }}">{{ $objet->titre }}</a>
                            @else
                                {{ $objet->titre }}
                            @endif
                        </td>
                        <td>{{ $objet->categorie?->nom }}</td>
                        <td>{{ $objet->partenaire?->surnom }}</td>
                        <td>{{ $objet->ville }}</td>
                        <td><span class="statut statut-{{ $objet->statut }}">{{ $libelles[$objet->statut] ?? $objet->statut }}</span></td>
                        <td>
                            @if ($objet->statut === 'en_attente')
                                {{-- un seul formulaire : « Refuser » envoie la raison, « Valider » va vers une autre adresse --}}
                                <form method="POST" action="{{ url('/Admin/objets/refuser/'.$objet->id) }}">
                                    @csrf
                                    <input type="text" name="raison" class="entree" maxlength="255"
                                           placeholder="Raison du refus" aria-label="Raison du refus" required>
                                    <button type="submit" class="bouton bouton-petit bouton-danger">Refuser</button>
                                    <button type="submit" class="bouton bouton-petit bouton-plein" formnovalidate
                                            formaction="{{ url('/Admin/objets/valider/'.$objet->id) }}">Valider</button>
                                </form>
                            @elseif ($objet->statut === 'refusee')
                                <span class="muet petit">En attente de correction</span>
                            @elseif ($objet->statut !== 'retiree')
                                <form method="POST" action="{{ url('/Admin/objets/retirer/'.$objet->id) }}"
                                      onsubmit="return confirm('Retirer cette annonce ?')">
                                    @csrf
                                    <input type="text" name="raison" class="entree" maxlength="255"
                                           placeholder="Raison du retrait" aria-label="Raison du retrait" required>
                                    <button type="submit" class="bouton bouton-petit bouton-danger">Retirer</button>
                                </form>
                            @else
                                <span class="muet petit">Déjà retirée</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muet">Aucune annonce trouvée.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $objets->links() }}
</div>
@endsection
