@extends('layouts.app')

@section('titre', 'Catégories')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
@endpush

@section('contenu')
<div class="conteneur page-admin">
    <h1>Catégories</h1>
    <p class="muet">Familles d'instruments proposées dans les annonces et la recherche.</p>

    @include('admin._onglets')

    {{-- ajouter une catégorie --}}
    <form method="POST" action="{{ url('/Admin/categories') }}" class="admin-filtres">
        @csrf
        <input type="text" name="nom" class="entree" maxlength="80" placeholder="Nouvelle catégorie (ex. Cuivres)"
               value="{{ old('nom') }}" aria-label="Nom de la nouvelle catégorie" required>
        <button type="submit" class="bouton bouton-plein bouton-petit">Ajouter</button>
    </form>
    @error('nom')
        <x-alerte type="erreur">{{ $message }}</x-alerte>
    @enderror

    <div class="admin-defile">
        <table class="admin-tableau">
            <thead>
                <tr>
                    <th>Nom</th>
                    <th>Annonces</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($categories as $categorie)
                    <tr>
                        <td>
                            <form method="POST" action="{{ url('/Admin/categories/modifier/'.$categorie->id) }}">
                                @csrf
                                <input type="text" name="nom" class="entree" maxlength="80" value="{{ $categorie->nom }}"
                                       aria-label="Nom de la catégorie {{ $categorie->nom }}" required>
                                <button type="submit" class="bouton bouton-petit">Renommer</button>
                            </form>
                        </td>
                        <td>{{ $categorie->objets_count }}</td>
                        <td>
                            @if ($categorie->objets_count === 0)
                                <form method="POST" action="{{ url('/Admin/categories/supprimer/'.$categorie->id) }}"
                                      onsubmit="return confirm('Supprimer cette catégorie ?')">
                                    @csrf
                                    <button type="submit" class="bouton bouton-petit bouton-danger">Supprimer</button>
                                </form>
                            @else
                                <span class="muet petit">Utilisée</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="muet">Aucune catégorie.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
