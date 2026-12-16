@extends('layouts.app')

@section('titre', 'Administration')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
@endpush

@section('contenu')
<div class="conteneur page-admin">
    <h1>Administration</h1>
    <p class="muet">Gestion des catégories, des comptes, des annonces et des demandes premium.</p>

    @include('admin._onglets')

    <div class="admin-chiffres">
        <a href="{{ url('/Admin/utilisateurs') }}">
            <strong>{{ $nbMembres }}</strong>
            <span class="muet">{{ $nbMembres > 1 ? 'membres' : 'membre' }}</span>
        </a>
        <a href="{{ url('/Admin/utilisateurs') }}">
            <strong>{{ $nbInactifs }}</strong>
            <span class="muet">{{ $nbInactifs > 1 ? 'comptes désactivés' : 'compte désactivé' }}</span>
        </a>
        <a href="{{ url('/Admin/objets?statut=en_attente') }}">
            <strong>{{ $nbEnAttente }}</strong>
            <span class="muet">{{ $nbEnAttente > 1 ? 'annonces à valider' : 'annonce à valider' }}</span>
        </a>
        <a href="{{ url('/Admin/premium') }}">
            <strong>{{ $nbDemandesPremium }}</strong>
            <span class="muet">{{ $nbDemandesPremium > 1 ? 'demandes premium' : 'demande premium' }}</span>
        </a>
        <a href="{{ url('/Admin/objets?statut=active') }}">
            <strong>{{ $nbAnnonces }}</strong>
            <span class="muet">{{ $nbAnnonces > 1 ? 'annonces en ligne' : 'annonce en ligne' }}</span>
        </a>
        <a href="{{ url('/Admin/objets?statut=retiree') }}">
            <strong>{{ $nbRetirees }}</strong>
            <span class="muet">{{ $nbRetirees > 1 ? 'annonces retirées' : 'annonce retirée' }}</span>
        </a>
        <a href="{{ url('/Admin/categories') }}">
            <strong>{{ $nbCategories }}</strong>
            <span class="muet">{{ $nbCategories > 1 ? 'catégories' : 'catégorie' }}</span>
        </a>
    </div>
</div>
@endsection
