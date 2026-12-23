@extends('layouts.app')

@section('titre', 'Mes réservations')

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

    <h1>Mes réservations</h1>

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
                {{-- Avis (Chaimaa, EF-22) --}}
                @can('evaluer', [App\Models\Avis::class, $reservation])
                    <p><a class="btn s" href="{{ url('/Avis/evaluer/'.$reservation->id) }}">Donner mon avis</a></p>
                @elseif ($reservation->statut === 'terminee' && $reservation->avis->contains('id_auteur', auth()->id()))
                    <p class="muet">Avis envoyé, merci.</p>
                @endif

                                @if ($reservation->statut === 'confirmee')
                    <p>
                        Propriétaire : {{ $reservation->objet->partenaire->prenom }} {{ $reservation->objet->partenaire->nom }}
                        · {{ $reservation->objet->partenaire->telephone }}
                    </p>
                @endif

                {{-- paiement en ligne d'une location acceptée --}}
                @if ($reservation->paiement)
                    <p class="muet">Payée en ligne le {{ $reservation->paiement->date_paiement->format('d/m/Y') }}</p>
                @endif
                @can('payer', $reservation)
                    <form method="POST" action="{{ url('/Reservations/payer/'.$reservation->id) }}">
                        @csrf
                        <button type="submit" class="btn s">Payer {{ number_format($reservation->prix_total, 0, ',', ' ') }} DH en ligne</button>
                    </form>
                    <p class="muet" style="font-size:14px">La caution se règle avec le propriétaire, à la remise de l'instrument.</p>
                @endcan

                {{-- B3 : annulation par le client avant la date de début (RG-07) --}}
                @if (in_array($reservation->statut, ['en_attente', 'confirmee'], true) && $reservation->date_debut->gt(today()))
                    <form method="POST" action="{{ url('/Reservations/annuler/'.$reservation->id) }}"
                          onsubmit="return confirm('Annuler cette réservation ?')">
                        @csrf
                        <button type="submit" class="btn s r">Annuler</button>
                    </form>
                @endif
            </article>
        @empty
            <p>Aucune réservation pour l'instant.</p>
        @endforelse
    </div>

    {{ $reservations->links() }}
</div>
@endsection