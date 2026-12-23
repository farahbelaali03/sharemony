@extends('layouts.app')

@section('titre', 'Réserver')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/comptes.css') }}">
@endpush

@php
    // dates possibles : pas avant aujourd'hui, et seulement dans la période de disponibilité (RG-03, RG-04)
    $dateMin = max(today(), $objet->date_debut_dispo)->format('Y-m-d');
    $dateMax = $objet->date_fin_dispo->format('Y-m-d');
@endphp

@section('contenu')
    <div class="card p32 col g20" style="max-width:520px;margin:40px auto">
        <div class="col g8">
            <h1 style="margin:0">Réserver : {{ $objet->titre }}</h1>
            <p>{{ $objet->ville }} · {{ number_format($objet->prix_jour, 0, ',', ' ') }} DH / jour · caution {{ number_format($objet->caution, 0, ',', ' ') }} DH</p>
            <p class="muet">Disponible du {{ $objet->date_debut_dispo->format('d/m/Y') }} au {{ $objet->date_fin_dispo->format('d/m/Y') }}</p>
        </div>

        <form method="POST" action="{{ url('/Reservations/reserver/'.$objet->id) }}" class="col g16" id="form-reserver"
              data-prix="{{ $objet->prix_jour }}" data-frais="{{ $objet->frais_livraison }}">
            @csrf

            <div class="f">
                <label for="debut">Du</label>
                {{-- la période choisie dans la recherche est reprise ici --}}
                <input id="debut" name="debut" type="date" required min="{{ $dateMin }}" max="{{ $dateMax }}"
                       value="{{ old('debut', request('debut')) }}"
                       class="in {{ $errors->has('debut') ? 'err' : '' }}">
                @error('debut')
                    <span class="err msg">{{ $message }}</span>
                @enderror
            </div>

            <div class="f">
                <label for="fin">Au</label>
                <input id="fin" name="fin" type="date" required min="{{ $dateMin }}" max="{{ $dateMax }}"
                       value="{{ old('fin', request('fin')) }}"
                       class="in {{ $errors->has('fin') ? 'err' : '' }}">
                @error('fin')
                    <span class="err msg">{{ $message }}</span>
                @enderror
            </div>

            @if ($objet->livraison_possible)
                <div class="f">
                    <label class="row g8">
                        <input type="checkbox" name="livraison" value="1" id="livraison" {{ old('livraison') ? 'checked' : '' }}>
                        Livraison à mon adresse ({{ number_format($objet->frais_livraison, 0, ',', ' ') }} DH)
                    </label>
                    @error('livraison')
                        <span class="err msg">{{ $message }}</span>
                    @enderror
                </div>

                {{-- l'adresse n'est demandée que si la livraison est cochée --}}
                <div class="f" id="bloc-adresse">
                    <label for="adresse_livraison">Adresse de livraison</label>
                    <input id="adresse_livraison" name="adresse_livraison" type="text"
                           value="{{ old('adresse_livraison', auth()->user()->adresse) }}"
                           class="in {{ $errors->has('adresse_livraison') ? 'err' : '' }}">
                    @error('adresse_livraison')
                        <span class="err msg">{{ $message }}</span>
                    @enderror
                </div>
            @endif

            {{-- total calculé dans le navigateur à titre indicatif ; le serveur recalcule le prix (RG-05) --}}
            <p id="total-reservation" class="muet"></p>

            <button type="submit" class="btn w">Envoyer la demande</button>
            <p class="muet" style="font-size:14px">Vous ne payez rien maintenant : le propriétaire doit d'abord accepter votre demande. Vous pourrez ensuite payer en ligne.</p>
        </form>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/reserver.js') }}"></script>
@endpush
