@extends('layouts.app')

@section('titre', 'Mon profil')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/comptes.css') }}">
@endpush

@section('contenu')
<div class="conteneur" style="max-width:620px;margin:40px auto">
    <div class="col g20">
        <div class="row sb g16">
            <h1 style="margin:0">Mon profil</h1>
            {{-- l'administrateur n'a pas de profil public (EF-09) --}}
            @if ($utilisateur->estMembre())
                <a class="btn g s" href="{{ route('membres.profil', $utilisateur->id) }}">
                    Voir mon profil public
                </a>
            @endif
        </div>

        {{-- Bloc 1 : Mes informations --}}
        <section class="card p32 col g20">
            <h2 style="margin:0">Mes informations</h2>

            <form method="POST" action="{{ url('/Utilisateurs/profil') }}" class="col g16">
                @csrf

                <div class="f">
                    <label for="email">Email (non modifiable)</label>
                    <input id="email" type="email" class="in"
                           value="{{ $utilisateur->email }}"
                           style="background:#F7F4EF;color:#6B645A"
                           readonly disabled>
                </div>

                @php
                    $champs = [
                        ['surnom', 'Surnom public', 'text'],
                        ['nom', 'Nom', 'text'],
                        ['prenom', 'Prénom', 'text'],
                        ['telephone', 'Téléphone (ex. 0612345678)', 'tel'],
                        ['adresse', 'Adresse', 'text'],
                        ['ville', 'Ville', 'text'],
                    ];
                @endphp

                @foreach ($champs as [$nom, $libelle, $type])
                    <div class="f">
                        <label for="{{ $nom }}">{{ $libelle }}</label>
                        <input id="{{ $nom }}" name="{{ $nom }}" type="{{ $type }}"
                               class="in {{ $errors->has($nom) ? 'err' : '' }}"
                               value="{{ old($nom, $utilisateur->$nom) }}" required>
                        @error($nom)
                            <span class="err msg">{{ $message }}</span>
                        @enderror
                    </div>
                @endforeach

                <button type="submit" class="btn w">Enregistrer les modifications</button>
            </form>
        </section>

        {{-- Bloc 2 : Changer mon mot de passe --}}
        <section class="card p32 col g20">
            <h2 style="margin:0">Changer mon mot de passe</h2>

            <form method="POST" action="{{ url('/Utilisateurs/profil/motDePasse') }}" class="col g16">
                @csrf

                <div class="f">
                    <label for="ancien">Ancien mot de passe</label>
                    <input id="ancien" name="ancien" type="password"
                           class="in {{ $errors->has('ancien') ? 'err' : '' }}" required>
                    @error('ancien')
                        <span class="err msg">{{ $message }}</span>
                    @enderror
                </div>

                <div class="f">
                    <label for="nouveau">Nouveau mot de passe (8 caractères min.)</label>
                    <input id="nouveau" name="nouveau" type="password"
                           class="in {{ $errors->has('nouveau') ? 'err' : '' }}" minlength="8" required>
                    @error('nouveau')
                        <span class="err msg">{{ $message }}</span>
                    @enderror
                </div>

                <div class="f">
                    <label for="nouveau_confirmation">Confirmer le nouveau mot de passe</label>
                    <input id="nouveau_confirmation" name="nouveau_confirmation" type="password"
                           class="in" minlength="8" required>
                </div>

                <button type="submit" class="btn w">Modifier le mot de passe</button>
            </form>
        </section>
    </div>
</div>
@endsection