@extends('layouts.app')

@section('titre', 'Réserver')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/comptes.css') }}">
@endpush

@section('contenu')
    <div class="card p32 col g20" style="max-width:520px;margin:40px auto">
        <div class="col g8">
            <h1 style="margin:0">Réserver ce {{ $objet->titre }}</h1>
            <p>{{ $objet->ville }} · {{ number_format($objet->prix_jour, 0, ',', ' ') }} DH / jour · caution {{ number_format($objet->caution, 0, ',', ' ') }} DH</p>
        </div>

        <form method="POST" action="{{ url('/Reservations/reserver/'.$objet->id) }}" class="col g16">
            @csrf

            <div class="f">
                <label for="debut">Du</label>
                <input id="debut" name="debut" type="date" required value="{{ old('debut') }}"
                       class="in {{ $errors->has('debut') ? 'err' : '' }}">
                @error('debut')
                    <span class="err msg">{{ $message }}</span>
                @enderror
            </div>

            <div class="f">
                <label for="fin">Au</label>
                <input id="fin" name="fin" type="date" required value="{{ old('fin') }}"
                       class="in {{ $errors->has('fin') ? 'err' : '' }}">
                @error('fin')
                    <span class="err msg">{{ $message }}</span>
                @enderror
            </div>

            @if ($objet->livraison_possible)
                <div class="f">
                    <label class="row g8">
                        <input type="checkbox" name="livraison" value="1" {{ old('livraison') ? 'checked' : '' }}>
                        Livraison à mon adresse ({{ number_format($objet->frais_livraison, 0, ',', ' ') }} DH)
                    </label>
                    @error('livraison')
                        <span class="err msg">{{ $message }}</span>
                    @enderror
                </div>
            @endif

            <div class="f">
                <label for="adresse_livraison">Adresse de livraison</label>
                <input id="adresse_livraison" name="adresse_livraison" type="text" value="{{ old('adresse_livraison') }}"
                       class="in {{ $errors->has('adresse_livraison') ? 'err' : '' }}">
                @error('adresse_livraison')
                    <span class="err msg">{{ $message }}</span>
                @enderror
            </div>

            <button type="submit" class="btn w">Envoyer la demande</button>
        </form>
    </div>
@endsection
