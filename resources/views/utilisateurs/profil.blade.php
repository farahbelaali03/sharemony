@extends('layouts.app')

@section('titre', 'Mon profil')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/comptes.css') }}">
@endpush

@section('contenu')
    <div class="card p32 col g20" style="max-width:520px;margin:40px auto">
        <h1 style="margin:0">Mon profil</h1>
        <p>Email : {{ $utilisateur->email }} (ne peut pas être modifié)</p>

        @if (session('succes'))
            <p>{{ session('succes') }}</p>
        @endif

        <form method="POST" action="{{ url('/Utilisateurs/profil') }}" class="col g16">
            @csrf

            @foreach ([
                ['surnom', 'Surnom public', 'text'],
                ['nom', 'Nom', 'text'],
                ['prenom', 'Prénom', 'text'],
                ['telephone', 'Téléphone', 'tel'],
                ['adresse', 'Adresse', 'text'],
                ['ville', 'Ville', 'text'],
            ] as [$nom, $libelle, $type])
                <div class="f">
                    <label for="{{ $nom }}">{{ $libelle }}</label>
                    <input id="{{ $nom }}" name="{{ $nom }}" type="{{ $type }}"
                           value="{{ old($nom, $utilisateur->$nom) }}" class="in {{ $errors->has($nom) ? 'err' : '' }}">
                    @error($nom)
                        <span class="err msg">{{ $message }}</span>
                    @enderror
                </div>
            @endforeach

            <h2 style="margin:0;font-size:18px">Changer de mot de passe (facultatif)</h2>

            <div class="f">
                <label for="mot_de_passe_actuel">Mot de passe actuel</label>
                <input id="mot_de_passe_actuel" name="mot_de_passe_actuel" type="password"
                       class="in {{ $errors->has('mot_de_passe_actuel') ? 'err' : '' }}">
                @error('mot_de_passe_actuel')
                    <span class="err msg">{{ $message }}</span>
                @enderror
            </div>

            <div class="f">
                <label for="nouveau_mot_de_passe">Nouveau mot de passe (8 caractères minimum)</label>
                <input id="nouveau_mot_de_passe" name="nouveau_mot_de_passe" type="password"
                       class="in {{ $errors->has('nouveau_mot_de_passe') ? 'err' : '' }}">
                @error('nouveau_mot_de_passe')
                    <span class="err msg">{{ $message }}</span>
                @enderror
            </div>

            <div class="f">
                <label for="nouveau_mot_de_passe_confirmation">Confirmation</label>
                <input id="nouveau_mot_de_passe_confirmation" name="nouveau_mot_de_passe_confirmation" type="password" class="in">
            </div>

            <button type="submit" class="btn w">Enregistrer</button>
        </form>
    </div>
@endsection
