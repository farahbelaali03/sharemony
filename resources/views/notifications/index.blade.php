@extends('layouts.app')

@section('titre', 'Notifications')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/comptes.css') }}">
    <link rel="stylesheet" href="{{ asset('css/notifications.css') }}">
@endpush

@section('contenu')
{{-- Maquette 21 : notifications du jour puis plus anciennes, non lues marquées d'un point --}}
<div class="conteneur notifs" id="liste-notifs" data-dernier-id="{{ $dernierId }}">
    <div class="notifs-entete">
        <h1>Notifications</h1>
        <div class="onglets">
            <a href="{{ url('/Notifications') }}" @class(['onglet', 'actif' => ! $nonLues])>Toutes</a>
            <a href="{{ url('/Notifications?filtre=non-lues') }}" @class(['onglet', 'actif' => $nonLues])>Non lues ({{ $nbNonLues }})</a>
        </div>
    </div>

    @if ($nbNonLues)
        <form method="POST" action="{{ url('/Notifications/toutLire') }}" class="notifs-tout-lire">
            @csrf
            <button type="submit" class="lien-bouton lk">Tout marquer comme lu</button>
        </form>
    @endif

    @php
        $groupes = $notifications->getCollection()->groupBy(
            fn ($notification) => $notification->date_creation->isToday() ? 'Aujourd’hui' : 'Plus tôt'
        );
    @endphp

    @forelse ($groupes as $jour => $liste)
        <h2 class="notifs-jour">{{ $jour }}</h2>
        <div class="card notifs-liste">
            @foreach ($liste as $notification)
                <div @class(['notif', 'non-lue' => ! $notification->lue])>
                    <div class="notif-texte">
                        <p>
                            <strong>{{ $notification->titre() }}</strong>
                            @if ($notification->detail() !== '')
                                <span class="muet">{{ $notification->detail() }}</span>
                            @endif
                        </p>
                        <div class="petit muet">
                            {{ $notification->date_creation->isToday() ? $notification->date_creation->format('H:i') : $notification->date_creation->translatedFormat('j M') }}
                            @if ($notification->lien)
                                ·
                                <form method="POST" action="{{ url('/Notifications/lire/'.$notification->id) }}" class="notif-ouvrir">
                                    @csrf
                                    <button type="submit" class="lien-bouton lk">Ouvrir</button>
                                </form>
                            @endif
                        </div>
                    </div>
                    @unless ($notification->lue)
                        <span class="point" aria-label="non lue"></span>
                    @endunless
                </div>
            @endforeach
        </div>
    @empty
        <p class="muet">{{ $nonLues ? 'Aucune notification non lue.' : 'Aucune notification pour l’instant.' }}</p>
    @endforelse

    {{ $notifications->links() }}
</div>
@endsection
