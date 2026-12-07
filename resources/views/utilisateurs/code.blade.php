@extends('layouts.app')

@section('titre', 'Code de connexion')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/comptes.css') }}">
@endpush

@section('contenu')
    <div class="card p32 col g20" style="max-width:480px;margin:40px auto">
        <h1 style="margin:0">Saisissez votre code</h1>
        <p>Nous venons de vous envoyer un code à six chiffres par email. Il est valable 10 minutes.</p>

        @if (session('succes'))
            <p>{{ session('succes') }}</p>
        @endif

        <form method="POST" action="{{ url('/Utilisateurs/code') }}" class="col g16">
            @csrf

            <div class="f">
                <label for="code">Code à six chiffres</label>
                <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code"
                       maxlength="6" required class="in {{ $errors->has('code') ? 'err' : '' }}">
                @error('code')
                    <span class="err msg">{{ $message }}</span>
                @enderror
            </div>

            <button type="submit" class="btn w">Valider</button>
        </form>

        <form method="POST" action="{{ url('/Utilisateurs/code/renvoyer') }}">
            @csrf
            <button type="submit" class="btn s g">Renvoyer le code</button>
        </form>
    </div>
@endsection
