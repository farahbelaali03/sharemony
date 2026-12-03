@extends('layouts.app')

@section('titre', 'Demandes reçues')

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

    <h1>Demandes reçues</h1>

    @if (session('succes'))
        <p>{{ session('succes') }}</p>
    @endif

    @forelse ($demandes as $demande)
        <article>
            <h2>{{ $demande->objet->titre }}</h2>
            <p>
                {{ $demande->date_debut->format('d/m/Y') }} → {{ $demande->date_fin->format('d/m/Y') }}
                · {{ $demande->livraison ? 'livraison' : 'retrait sur place' }}
                · {{ number_format($demande->prix_total, 0, ',', ' ') }} DH
            </p>
            <p>Client : {{ $demande->client->surnom }} · {{ $libelles[$demande->statut] ?? $demande->statut }}</p>

            {{-- RG-06 : coordonnées visibles seulement après confirmation --}}
            @if ($demande->statut === 'confirmee')
                <p>{{ $demande->client->nom }} {{ $demande->client->prenom }} · {{ $demande->client->telephone }}</p>
                @if ($demande->livraison)
                    <p>Livrer à : {{ $demande->adresse_livraison }}</p>
                @endif
            @endif

            @if ($demande->statut === 'en_attente')
                <form method="POST" action="{{ url('/Reservations/accepter/'.$demande->id) }}">
                    @csrf
                    <button type="submit">Accepter</button>
                </form>
                <form method="POST" action="{{ url('/Reservations/refuser/'.$demande->id) }}">
                    @csrf
                    <button type="submit">Refuser</button>
                </form>
            @endif
        </article>
    @empty
        <p>Aucune demande pour l'instant.</p>
    @endforelse

    {{ $demandes->links() }}
@endsection