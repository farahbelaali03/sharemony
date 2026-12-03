@extends('layouts.app')

@section('titre', 'Mes réservations')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/comptes.css') }}">
@endpush

@section('contenu')
    @php
        $libelles = [
            'en_attente' => 'En attente',
            'confirmee' => 'Confirmée',
            'refusee' => 'Refusée',
            'annulee' => 'Annulée',
            'terminee' => 'Terminée',
        ];
        $styles = [
            'en_attente' => 'at',
            'confirmee' => 'co',
            'refusee' => 're',
            'annulee' => 'an',
            'terminee' => 'te',
        ];
    @endphp

    <h1>Mes réservations</h1>

    @if (session('succes'))
        <p class="st co">{{ session('succes') }}</p>
    @endif

    <div class="col g16">
        @forelse ($reservations as $reservation)
            <article class="card p24 col g8">
                <div class="row sb">
                    <h2 style="margin:0;font-size:20px">{{ $reservation->objet->titre }}</h2>
                    <span class="st {{ $styles[$reservation->statut] ?? '' }}">
                        {{ $libelles[$reservation->statut] ?? $reservation->statut }}
                    </span>
                </div>
                <p>
                    {{ $reservation->date_debut->format('d/m/Y') }} → {{ $reservation->date_fin->format('d/m/Y') }}
                    · {{ $reservation->livraison ? 'livraison' : 'retrait' }}
                    · {{ number_format($reservation->prix_total, 0, ',', ' ') }} DH
                </p>
            </article>
        @empty
            <p>Aucune réservation pour l'instant.</p>
        @endforelse
    </div>

    {{ $reservations->links() }}
@endsection
