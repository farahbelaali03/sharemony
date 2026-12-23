@extends('layouts.app')

@section('titre', 'Paiements')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
@endpush

@section('contenu')
@php
    $libelles = ['paye' => 'Payé', 'a_rembourser' => 'À rembourser', 'rembourse' => 'Remboursé'];
    $styles = ['paye' => 'statut-active', 'a_rembourser' => 'statut-retiree', 'rembourse' => 'statut-archivee'];
@endphp
<div class="conteneur page-admin">
    <h1>Paiements</h1>
    <p class="muet">Paiements en ligne reçus : {{ number_format((float) $total, 2, ',', ' ') }} DH.</p>

    @include('admin._onglets')

    <div class="admin-defile">
        <table class="admin-tableau">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Membre</th>
                    <th>Paiement</th>
                    <th>Montant</th>
                    <th>État</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($paiements as $paiement)
                    <tr>
                        <td class="court">{{ $paiement->date_paiement->format('d/m/Y H:i') }}</td>
                        <td>{{ $paiement->utilisateur->surnom }}</td>
                        <td>{{ $paiement->libelle() }}</td>
                        <td class="court">{{ number_format((float) $paiement->montant, 2, ',', ' ') }} DH</td>
                        <td>
                            <span class="{{ $styles[$paiement->statut] }}">{{ $libelles[$paiement->statut] }}</span>
                            @if ($paiement->statut === 'a_rembourser')
                                <form method="POST" action="{{ url('/Admin/paiements/rembourser/'.$paiement->id) }}">
                                    @csrf
                                    <button type="submit" class="bouton bouton-petit">Rembourser</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="muet">Aucun paiement pour le moment.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $paiements->links() }}
</div>
@endsection
