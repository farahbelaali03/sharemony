@extends('layouts.app')

@section('titre', 'Mes réservations')

@section('contenu')
    @php
        $libelles = [
            'en_attente' => 'En attente',
            'confirmee' => 'Confirmée',
            'refusee' => 'Refusée',
            'annulee' => 'Annulée',
            'terminee' => 'Terminée',
        ];
    @endphp

    <h1>Mes réservations</h1>

    @if (session('succes'))
        <p>{{ session('succes') }}</p>
    @endif

    @forelse ($reservations as $reservation)
        <article>
            <h2>{{ $reservation->objet->titre }}</h2>
            <p>
                {{ $reservation->date_debut->format('d/m/Y') }} → {{ $reservation->date_fin->format('d/m/Y') }}
                · {{ $reservation->livraison ? 'livraison' : 'retrait' }}
            </p>
            <p>
                {{ $libelles[$reservation->statut] ?? $reservation->statut }}
                · {{ number_format($reservation->prix_total, 0, ',', ' ') }} DH
            </p>
        </article>
    @empty
        <p>Aucune réservation pour l'instant.</p>
    @endforelse

    {{ $reservations->links() }}
@endsection