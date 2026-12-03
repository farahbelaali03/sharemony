@extends('layouts.app')

@section('titre', 'Inscription')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/comptes.css') }}">
@endpush

@section('contenu')
    <div class="card p32 col g20" style="max-width:520px;margin:40px auto">
        <h1 style="margin:0">Créer mon compte</h1>

        <form method="POST" action="{{ url('/Utilisateurs/inscription') }}" class="col g16">
            @csrf

            @php
                $champs = [
                    ['surnom', 'Surnom public', 'text'],
                    ['nom', 'Nom', 'text'],
                    ['prenom', 'Prénom', 'text'],
                    ['telephone', 'Téléphone (ex. 0612345678)', 'tel'],
                    ['email', 'Email', 'email'],
                    ['adresse', 'Adresse', 'text'],
                    ['ville', 'Ville', 'text'],
                    ['mot_de_passe', 'Mot de passe', 'password'],
                    ['mot_de_passe_confirmation', 'Confirmation', 'password'],
                ];
            @endphp

            @foreach ($champs as [$nom, $libelle, $type])
                <div class="f">
                    <label for="{{ $nom }}">{{ $libelle }}</label>
                    <input id="{{ $nom }}" name="{{ $nom }}" type="{{ $type }}"
                           class="in {{ $errors->has($nom) ? 'err' : '' }}"
                           value="{{ $type === 'password' ? '' : old($nom) }}" required>
                    @error($nom)
                        <span class="err msg">{{ $message }}</span>
                    @enderror
                </div>
            @endforeach


            <button type="submit" class="btn w">Créer mon compte</button>
        </form>

        <p>Déjà un compte ? <a class="lk" href="{{ url('/Utilisateurs/connexion') }}">Se connecter</a></p>
    </div>
@endsection
