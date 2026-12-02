@extends('layouts.app')

@section('titre', 'Réserver')

@section('contenu')
    <h1>Réserver ce {{ $objet->titre }}</h1>
    <p>{{ $objet->ville }} · {{ number_format($objet->prix_jour, 0, ',', ' ') }} DH / jour · caution {{ number_format($objet->caution, 0, ',', ' ') }} DH</p>

    <form method="POST" action="{{ url('/Reservations/reserver/'.$objet->id) }}">
        @csrf

        <label for="debut">Du</label>
        <input id="debut" name="debut" type="date" value="{{ old('debut') }}" required>
        @error('debut')
            <p class="erreur">{{ $message }}</p>
        @enderror

        <label for="fin">Au</label>
        <input id="fin" name="fin" type="date" value="{{ old('fin') }}" required>
        @error('fin')
            <p class="erreur">{{ $message }}</p>
        @enderror

        @if ($objet->livraison_possible)
            <label>
                <input type="checkbox" name="livraison" value="1" {{ old('livraison') ? 'checked' : '' }}>
                Livraison à mon adresse ({{ number_format($objet->frais_livraison, 0, ',', ' ') }} DH)
            </label>
            @error('livraison')
                <p class="erreur">{{ $message }}</p>
            @enderror
        @endif

        <label for="adresse_livraison">Adresse de livraison</label>
        <input id="adresse_livraison" name="adresse_livraison" type="text" value="{{ old('adresse_livraison') }}">
        @error('adresse_livraison')
            <p class="erreur">{{ $message }}</p>
        @enderror

        <button type="submit">Envoyer la demande</button>
    </form>
@endsection