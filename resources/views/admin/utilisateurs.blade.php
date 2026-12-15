@extends('layouts.app')

@section('titre', 'Utilisateurs')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
@endpush

@section('contenu')
<div class="conteneur page-admin">
    <h1>Utilisateurs</h1>
    <p class="muet">Un compte désactivé ne peut plus se connecter et ses annonces disparaissent de la recherche.</p>

    @include('admin._onglets')

    <form method="GET" action="{{ url('/Admin/utilisateurs') }}" class="admin-filtres">
        <input type="search" name="email" class="entree" placeholder="Rechercher par email"
               value="{{ $email }}" aria-label="Rechercher par email">
        <button type="submit" class="bouton bouton-petit">Rechercher</button>
        @if ($email !== '')
            <a href="{{ url('/Admin/utilisateurs') }}" class="muet">Effacer</a>
        @endif
    </form>

    @error('raison')
        <x-alerte type="erreur">{{ $message }}</x-alerte>
    @enderror

    <div class="admin-defile">
        <table class="admin-tableau">
            <thead>
                <tr>
                    <th>Surnom</th>
                    <th>Email</th>
                    <th>Rôle</th>
                    <th>Inscrit le</th>
                    <th>Annonces</th>
                    <th>État</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($utilisateurs as $membre)
                    <tr>
                        <td>{{ $membre->surnom }}</td>
                        <td>{{ $membre->email }}</td>
                        <td>{{ $membre->role === 'admin' ? 'Administrateur' : 'Membre' }}</td>
                        <td>{{ $membre->date_inscription?->format('d/m/Y') }}</td>
                        <td>{{ $membre->objets_count }}</td>
                        <td>
                            <span class="{{ $membre->actif ? 'etat-actif' : 'etat-inactif' }}">
                                {{ $membre->actif ? 'Actif' : 'Désactivé' }}
                            </span>
                        </td>
                        <td>
                            @if ($membre->id !== auth()->id())
                                <form method="POST" action="{{ url('/Admin/utilisateurs/activer/'.$membre->id) }}"
                                      onsubmit="return confirm('{{ $membre->actif ? 'Désactiver' : 'Réactiver' }} ce compte ?')">
                                    @csrf
                                    @if ($membre->actif)
                                        <input type="text" name="raison" class="entree" maxlength="255"
                                               placeholder="Raison" aria-label="Raison de la désactivation" required>
                                    @endif
                                    <button type="submit" @class(['bouton', 'bouton-petit', 'bouton-danger' => $membre->actif])>
                                        {{ $membre->actif ? 'Désactiver' : 'Réactiver' }}
                                    </button>
                                </form>
                            @else
                                <span class="muet petit">Vous</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="muet">Aucun utilisateur trouvé.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $utilisateurs->links() }}
</div>
@endsection
