@extends('layouts.app')

@section('titre', 'Connexion')

@section('contenu')
    <h1>Se connecter</h1>

    <form method="POST" action="{{ url('/Utilisateurs/connexion') }}">
        @csrf

        <div>
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required>
            @error('email')
                <p class="erreur">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="mot_de_passe">Mot de passe</label>
            <input id="mot_de_passe" name="mot_de_passe" type="password" required>
            @error('mot_de_passe')
                <p class="erreur">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit">Se connecter</button>
    </form>

    <p>Pas encore de compte ? <a href="{{ route('inscription') }}">S'inscrire</a></p>
@endsection