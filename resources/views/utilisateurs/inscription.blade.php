@extends('layouts.app')

@section('titre', 'Inscription')

@section('contenu')
    <h1>Créer mon compte</h1>

    <form method="POST" action="{{ url('/Utilisateurs/inscription') }}">
        @csrf

        @php
            $champs = [
                ['surnom', 'Surnom public', 'text'],
                ['nom', 'Nom', 'text'],
                ['prenom', 'Prénom', 'text'],
                ['telephone', 'Téléphone', 'tel'],
                ['email', 'Email', 'email'],
                ['adresse', 'Adresse', 'text'],
                ['ville', 'Ville', 'text'],
                ['mot_de_passe', 'Mot de passe', 'password'],
                ['mot_de_passe_confirmation', 'Confirmation', 'password'],
            ];
        @endphp

        @foreach ($champs as [$nom, $libelle, $type])
            <div>
                <label for="{{ $nom }}">{{ $libelle }}</label>
                <input id="{{ $nom }}" name="{{ $nom }}" type="{{ $type }}"
                       value="{{ $type === 'password' ? '' : old($nom) }}">
                @error($nom)
                    <p class="erreur">{{ $message }}</p>
                @enderror
            </div>
        @endforeach

        {{-- Non présent dans la maquette 04 : à valider avec Souraya --}}
        <fieldset>
            <legend>Je souhaite</legend>
            <label><input type="radio" name="role" value="client" {{ old('role', 'client') === 'client' ? 'checked' : '' }}> Louer des instruments</label>
            <label><input type="radio" name="role" value="partenaire" {{ old('role') === 'partenaire' ? 'checked' : '' }}> Proposer des instruments</label>
            @error('role')
                <p class="erreur">{{ $message }}</p>
            @enderror
        </fieldset>

        <button type="submit">Créer mon compte</button>
    </form>
@endsection