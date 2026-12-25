@extends('layouts.app')

@section('titre', 'Demandes reçues')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/comptes.css') }}">
@endpush

@section('contenu')
<div class="conteneur" style="padding-top:40px;padding-bottom:40px">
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

    <h1>Demandes reçues</h1>


    <div class="col g16">
        @forelse ($demandes as $demande)
            <article class="card p24 col g8">
                <div class="row sb">
                    <h2 style="margin:0;font-size:20px">{{ $demande->objet->titre }}</h2>
                    <span class="st {{ $styles[$demande->statut] ?? '' }}">
                        {{ $libelles[$demande->statut] ?? $demande->statut }}
                    </span>
                </div>

                <p>
                    {{ $demande->date_debut->format('d/m/Y') }} → {{ $demande->date_fin->format('d/m/Y') }}
                    · {{ $demande->livraison ? 'livraison' : 'retrait sur place' }}
                    · {{ number_format($demande->prix_total, 0, ',', ' ') }} DH
                </p>
               <p>Client : <a class="lk" href="{{ url('/Clients/'.$demande->client->id) }}">{{ $demande->client->surnom }}</a></p>

                {{-- RG-06 : coordonnées visibles seulement après confirmation --}}
                @if ($demande->statut === 'confirmee')
                    <p>{{ $demande->client->prenom }} {{ $demande->client->nom }} · {{ $demande->client->telephone }}</p>
                    @if ($demande->livraison)
                        <p>Livrer à : {{ $demande->adresse_livraison }}</p>
                    @endif
                @endif

                @if ($demande->paiement)
                    <p><strong>Payée en ligne</strong> le {{ $demande->paiement->date_paiement->format('d/m/Y') }}</p>
                @elseif ($demande->statut === 'confirmee')
                    <p class="muet">Pas encore payée en ligne.</p>
                @endif

                @if ($demande->statut === 'en_attente' && $demande->date_debut->lt(today()))
                    <p class="muet">La date de début est passée : cette demande ne peut plus être acceptée.</p>
                @elseif ($demande->statut === 'en_attente')
                    <div class="row g8">
                        <form method="POST" action="{{ url('/Reservations/accepter/'.$demande->id) }}">
                            @csrf
                            <button type="submit" class="btn s">Accepter</button>
                        </form>
                        <form method="POST" action="{{ url('/Reservations/refuser/'.$demande->id) }}">
                            @csrf
                            <button type="submit" class="btn s g">Refuser</button>
                        </form>
                    </div>
                @endif

                {{-- Avis (Chaimaa, EF-22) --}}
                @can('evaluer', [App\Models\Avis::class, $demande])
                    <p><a class="btn s" href="{{ url('/Avis/evaluer/'.$demande->id) }}">Donner mon avis</a></p>
                @elseif ($demande->statut === 'terminee' && $demande->avis->contains('id_auteur', auth()->id()))
                    <p class="muet">Avis envoyé, merci.</p>
                @endif
            </article>
        @empty
            <p>Aucune demande pour l'instant.</p>
        @endforelse
    </div>

    {{ $demandes->links() }}

</div>
@endsection
