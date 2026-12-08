@extends('layouts.app')

@section('titre', 'Nouveau mot de passe')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/comptes.css') }}">
@endpush

@section('contenu')
    <div class="card p32 col g20" style="max-width:480px;margin:40px auto">
        <h1 style="margin:0">Nouveau mot de passe</h1>

        <form method="POST" action="{{ url('/Utilisateurs/reinitialiser') }}" class="col g16">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div class="f">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required
                       class="in {{ $errors->has('email') ? 'err' : '' }}">
                @error('email')
                    <span class="err msg">{{ $message }}</span>
                @enderror
            </div>

            <div class="f">
                <label for="password">Nouveau mot de passe (8 caractères minimum)</label>
                <input id="password" name="password" type="password" required
                       class="in {{ $errors->has('password') ? 'err' : '' }}">
                @error('password')
                    <span class="err msg">{{ $message }}</span>
                @enderror
            </div>

            <div class="f">
                <label for="password_confirmation">Confirmation</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required class="in">
            </div>

            <button type="submit" class="btn w">Enregistrer le mot de passe</button>
        </form>
    </div>
@endsection
