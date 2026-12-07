@extends('layouts.app')

@section('titre', 'Évaluation')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/comptes.css') }}">
    <link rel="stylesheet" href="{{ asset('css/avis.css') }}">
@endpush

@section('contenu')
@php
    // Maquette 18 (client) ou 19 (propriétaire)
    $objet = $reservation->objet;
    $photo = $objet->photos->first();
    $periode = 'du '.$reservation->date_debut->translatedFormat('j').' au '.$reservation->date_fin->translatedFormat('j F Y');
    $sousTitre = $estClient
        ? $objet->titre.', loué à '.$autre->surnom.' '.$periode
        : $objet->titre.', loué par '.$autre->surnom.' '.$periode;
    // champ du formulaire => titre affiché
    $lignes = $estClient
        ? [['champ' => 'note_etat', 'titre' => 'État de l’objet'], ['champ' => 'note_sympathie', 'titre' => 'Sympathie de '.$autre->surnom]]
        : [['champ' => 'note_sympathie', 'titre' => 'Sympathie du client']];
@endphp

<div class="conteneur evaluation">
    <div class="evaluation-photo">
        @if ($photo)
            <img src="{{ url('/Photos/'.$photo->id) }}" alt="{{ $objet->titre }}">
        @else
            <span class="photo-vide">Photo à venir</span>
        @endif
    </div>

    <form method="POST" action="{{ url('/Avis/evaluer/'.$reservation->id) }}" class="evaluation-form">
        @csrf
        <p class="st te">Location terminée</p>
        <h1>{{ $estClient ? 'Comment s’est passée votre location ?' : 'Comment s’est passée la location ?' }}</h1>
        <p class="muet evaluation-sous-titre">{{ $sousTitre }}</p>

        @foreach ($lignes as $ligne)
            <fieldset class="evaluation-ligne">
                <legend>{{ $ligne['titre'] }}</legend>
                <div class="etoiles-saisie">
                    @for ($n = 5; $n >= 1; $n--)
                        <input type="radio" id="{{ $ligne['champ'] }}-{{ $n }}" name="{{ $ligne['champ'] }}" value="{{ $n }}"
                               @checked((int) old($ligne['champ']) === $n) required>
                        <label for="{{ $ligne['champ'] }}-{{ $n }}" title="{{ $n }} {{ $n > 1 ? 'étoiles' : 'étoile' }}">
                            <span class="visuellement-cache">{{ $n }} {{ $n > 1 ? 'étoiles' : 'étoile' }}</span>★
                        </label>
                    @endfor
                </div>
                @error($ligne['champ'])<span class="err msg">{{ $message }}</span>@enderror
            </fieldset>
        @endforeach

        <div class="f evaluation-commentaire">
            <label for="commentaire">Commentaire <span class="muet">(facultatif)</span></label>
            <textarea id="commentaire" name="commentaire" class="in" maxlength="1000" rows="6"
                      placeholder="{{ $estClient ? 'Le son, les conseils, la remise de l’instrument…' : 'Ponctualité, soin apporté à l’instrument…' }}">{{ old('commentaire') }}</textarea>
            @error('commentaire')<span class="err msg">{{ $message }}</span>@enderror
        </div>

        <p class="muet petit">Votre avis sera visible quand {{ $autre->surnom }} aura répondu, ou au plus tard le
            {{ \App\Models\Avis::dateLimite($reservation)->format('d/m/Y') }}.</p>

        <button type="submit" class="btn w">Envoyer mon avis</button>
    </form>
</div>
@endsection
