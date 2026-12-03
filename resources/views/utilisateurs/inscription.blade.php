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
                    ['telephone', 'Téléphone', 'tel'],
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
                           value="{{ $type === 'password' ? '' : old($nom) }}">
                    @error($nom)
                        <span class="err msg">{{ $message }}</span>
                    @enderror
                </div>
            @endforeach

            {{-- Non présent dans la maquette 04 : à valider avec Souraya --}}
            <div class="f">
                <label>Je souhaite</label>
                <div class="col g8">
                    <label class="row g8">
                        <input type="radio" name="role" value="client" {{ old('role', 'client') === 'client' ? 'checked' : '' }}>
                        Louer des instruments
                    </label>
                    <label class="row g8">
                        <input type="radio" name="role" value="partenaire" {{ old('role') === 'partenaire' ? 'checked' : '' }}>
                        Proposer des instruments
                    </label>
                </div>
                @error('role')
                    <span class="err msg">{{ $message }}</span>
                @enderror
            </div>

            <button type="submit" class="btn w">Créer mon compte</button>
        </form>
    </div>
@endsection
