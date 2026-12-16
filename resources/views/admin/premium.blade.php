@extends('layouts.app')

@section('titre', 'Demandes premium')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
@endpush

@section('contenu')
<div class="conteneur page-admin">
    <h1>Demandes premium</h1>
    <p class="muet">Une demande acceptée active le premium dès maintenant, ou prolonge celui en cours.</p>

    @include('admin._onglets')

    @error('raison')
        <x-alerte type="erreur">{{ $message }}</x-alerte>
    @enderror

    <div class="admin-defile">
        <table class="admin-tableau">
            <thead>
                <tr>
                    <th>Annonce</th>
                    <th>Propriétaire</th>
                    <th>Durée</th>
                    <th>Demandée le</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($demandes as $demande)
                    <tr>
                        <td>
                            @if ($demande->objet->statut === 'active')
                                <a href="{{ url('/Annonces/'.$demande->id_objet) }}">{{ $demande->objet->titre }}</a>
                            @else
                                {{ $demande->objet->titre }} <span class="muet petit">(plus en ligne)</span>
                            @endif
                        </td>
                        <td>{{ $demande->objet->partenaire?->surnom }}</td>
                        <td class="court">{{ $demande->duree_jours }} jours</td>
                        <td class="court">{{ $demande->date_demande->format('d/m/Y') }}</td>
                        <td>
                            {{-- même présentation que la validation des annonces --}}
                            <form method="POST" action="{{ url('/Admin/premium/refuser/'.$demande->id) }}">
                                @csrf
                                <input type="text" name="raison" class="entree" maxlength="255" list="raisons-premium"
                                       placeholder="Raison du refus" aria-label="Raison du refus" required>
                                <button type="submit" class="bouton bouton-petit bouton-danger">Refuser</button>
                                @if ($demande->objet->statut === 'active')
                                    <button type="submit" class="bouton bouton-petit bouton-plein" formnovalidate
                                            formaction="{{ url('/Admin/premium/accepter/'.$demande->id) }}">Accepter</button>
                                @endif
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="muet">Aucune demande en attente.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- raisons proposées dans le champ (l'admin peut aussi écrire la sienne) --}}
    <datalist id="raisons-premium">
        <option value="Annonce non conforme aux règles du site">
        <option value="Annonce retirée ou archivée">
        <option value="Une option premium est déjà en cours">
    </datalist>

    {{ $demandes->links() }}
</div>
@endsection
