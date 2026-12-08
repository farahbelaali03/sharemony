@extends('layouts.app')

@section('titre', 'Mot de passe oublié')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/comptes.css') }}">
@endpush

@section('contenu')
    <div class="card p32 col g20" style="max-width:480px;margin:40px auto">
        <h1 style="margin:0">Mot de passe oublié</h1>
        <p>Indiquez votre email : nous vous enverrons un lien pour choisir un nouveau mot de passe.</p>

        @if (session('succes'))
            <p>{{ session('succes') }}</p>
        @endif

        <form method="POST" action="{{ url('/Utilisateurs/motDePasseOublie') }}" class="col g16">
            @csrf
            <div class="f">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required
                       class="in {{ $errors->has('email') ? 'err' : '' }}">
                @error('email')
                    <span class="err msg">{{ $message }}</span>
                @enderror
            </div>
            <button type="submit" class="btn w">Envoyer le lien</button>
        </form>

        <p><a class="lk" href="{{ url('/Utilisateurs/connexion') }}">Retour à la connexion</a></p>
    </div>
@endsection
