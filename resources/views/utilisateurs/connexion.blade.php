@extends('layouts.app')

@section('titre', 'Connexion')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/comptes.css') }}">
@endpush

@section('contenu')
    <div class="card p32 col g20" style="max-width:480px;margin:40px auto">
        <h1 style="margin:0">Se connecter</h1>

        @if (session('succes'))
            <p>{{ session('succes') }}</p>
        @endif

        <form method="POST" action="{{ url('/Utilisateurs/connexion') }}" class="col g16">
            @csrf

            <div class="f">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required
                       class="in {{ $errors->has('email') ? 'err' : '' }}">
                @error('email')
                    <span class="err msg">{{ $message }}</span>
                @enderror
            </div>

            <div class="f">
                <label for="mot_de_passe">Mot de passe</label>
                <input id="mot_de_passe" name="mot_de_passe" type="password" required
                       class="in {{ $errors->has('mot_de_passe') ? 'err' : '' }}">
                @error('mot_de_passe')
                    <span class="err msg">{{ $message }}</span>
                @enderror
            </div>

            <button type="submit" class="btn w">Se connecter</button>
        </form>

        <p><a class="lk" href="{{ url('/Utilisateurs/motDePasseOublie') }}">Mot de passe oublié ?</a></p>
        <p>Pas encore de compte ? <a class="lk" href="{{ url('/Utilisateurs/inscription') }}">S'inscrire</a></p>
    </div>
@endsection
