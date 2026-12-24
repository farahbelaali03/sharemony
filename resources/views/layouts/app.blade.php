<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('titre')@yield('titre') · @endif{{ config('app.name', 'Sharemony') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;0,700;1,400;1,600&family=Pinyon+Script&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap">
    <link rel="icon" href="{{ asset('images/logo-royal.webp') }}" type="image/webp">
    <link rel="stylesheet" href="{{ asset('css/sharemony.css') }}">
    @stack('styles')
</head>
<body>
@php
    $utilisateur = auth()->user();
    $role = $utilisateur?->role;

    $liensAccueil = (! $utilisateur && request()->is('/')) ? [
        ['Familles', '#familles', ''],
        ['À la une', '#a-la-une', ''],
    ] : [];

    $liensEspaceMembre = [
        ['Mes réservations', '/Reservations/mesReservations', 'Reservations/mes*'],
        ['Mes annonces', '/Objets/mesAnnonces', 'Objets/mesAnnonces*'],
        ['Demandes reçues', '/Reservations/demandes', 'Reservations/demandes*'],
        ['Messagerie', '/Messages', 'Messages*'],
        ['Alertes', '/Abonnements', 'Abonnements*'],
        ['Mon profil', '/Utilisateurs/profil', 'Utilisateurs/profil*'],
    ];

    $espaceActif = collect($liensEspaceMembre)->contains(
        fn ($lien) => $lien[2] !== '' && request()->is($lien[2])
    );

    $liens = match ($role) {
        'membre' => [
            ['Rechercher', '/Recherche', 'Recherche*'],
        ],
        'admin' => [
            ['Rechercher', '/Recherche', 'Recherche*'],
            ['Administration', '/Admin', 'Admin*'],
            ['Mon profil', '/Utilisateurs/profil', 'Utilisateurs/profil*'],
        ],
        default => array_merge($liensAccueil, [
            ['Rechercher', '/Recherche', 'Recherche*'],
            ['Proposer un instrument', '/Objets/ajouter', 'Objets/ajouter*'],
        ]),
    };

    $peutPublier = $role === 'membre';
@endphp

<header class="entete">
    <div class="conteneur entete-interieur">
        <a class="logo" href="{{ url('/') }}" aria-label="Sharemony, accueil">
            <img src="{{ asset('images/logo-royal.webp') }}" alt="Sharemony" width="38" height="38" style="object-fit: contain;">
            <span class="logo-texte">SHARE<span>MONY</span></span>
        </a>

        <button type="button" class="menu-bouton" id="menu-bouton" aria-controls="menu-principal"
                aria-expanded="false" aria-label="Ouvrir le menu">
            <x-icone nom="menu" taille="20" />
            <x-icone nom="fermer" taille="20" />
        </button>

        <nav class="menu" id="menu-principal" aria-label="Navigation principale">
            <div class="menu-liens">
                @foreach ($liens as $lien)
                    @php($estAncre = str_starts_with($lien[1], '#'))
                    <a href="{{ $estAncre ? $lien[1] : url($lien[1]) }}"
                       @class(['actif' => ! $estAncre && $lien[2] !== '' && request()->is($lien[2])])>{{ $lien[0] }}</a>
                @endforeach

                @if ($role === 'membre')
                    <div class="menu-deroulant" id="menu-espace">
                        <button type="button"
                                class="menu-deroulant-bouton {{ $espaceActif ? 'actif' : '' }}"
                                id="bouton-espace"
                                aria-expanded="false"
                                aria-controls="panneau-espace">
                            <span>Mon espace</span>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>
                        </button>
                        <div class="menu-deroulant-panneau" id="panneau-espace" role="menu">
                            @foreach ($liensEspaceMembre as $item)
                                <a href="{{ url($item[1]) }}"
                                   role="menuitem"
                                   @class(['actif' => $item[2] !== '' && request()->is($item[2])])>{{ $item[0] }}</a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <div class="menu-compte">
                @guest
                    <a href="{{ url('/Utilisateurs/connexion') }}">Se connecter</a>
                    <a class="bouton bouton-plein bouton-petit" href="{{ url('/Utilisateurs/inscription') }}">S'inscrire</a>
                @else
                    @php($nbNonLues = $utilisateur->notifications()->where('lue', false)->count())
                    <a class="icone-lien" id="cloche-notifs" href="{{ url('/Notifications') }}"
                       data-url-non-lues="{{ url('/Notifications/nonLues') }}"
                       aria-label="Notifications{{ $nbNonLues ? ', '.$nbNonLues.' non lue'.($nbNonLues > 1 ? 's' : '') : '' }}">
                        <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9a6 6 0 0 1 12 0c0 6 2 7 2 7H4s2-1 2-7"/><path d="M10 20a2 2 0 0 0 4 0"/></svg>
                        @if ($nbNonLues)<span class="pastille" aria-hidden="true">{{ $nbNonLues > 9 ? '9+' : $nbNonLues }}</span>@endif
                    </a>
                    @if ($peutPublier)
                        <a class="bouton bouton-plein bouton-petit" href="{{ url('/Objets/ajouter') }}">+ Publier</a>
                    @endif
                    {{-- Nom du membre connecté : on voit tout de suite avec quel compte on est connecté --}}
                    <span class="nom-connecte" title="Connecté en tant que {{ $utilisateur->surnom }}">{{ $utilisateur->surnom }}</span>
                    <form method="POST" action="{{ url('/Utilisateurs/deconnexion') }}" class="form-deconnexion">
                        @csrf
                        <button type="submit" class="lien-bouton">Déconnexion</button>
                    </form>
                @endguest
            </div>
        </nav>
    </div>
</header>

@if (session('succes') || session('erreur'))
    <div class="zone-toasts" id="zone-toasts" aria-live="polite">
        @if (session('succes'))
            <x-alerte type="succes">{{ session('succes') }}</x-alerte>
        @endif
        @if (session('erreur'))
            <x-alerte type="erreur">{{ session('erreur') }}</x-alerte>
        @endif
    </div>
@endif

<main class="contenu">
    @yield('contenu')
</main>

<footer class="pied">
    <div class="conteneur pied-ornement" aria-hidden="true"><span></span><small>◆</small><span></span></div>
    <div class="conteneur pied-interieur">
        <span class="pied-devise">Chaque instrument mérite d'être joué.</span>
        <span class="pied-liens">
            <a href="{{ url('/Recherche') }}">Rechercher</a>
            @if ($utilisateur?->estAdmin())
                <a href="{{ url('/Admin') }}">Administration</a>
            @else
                <a href="{{ url('/Objets/ajouter') }}">Proposer un instrument</a>
            @endif
            <a href="{{ url('/credits') }}">Guide & mentions</a>
        </span>
        <span class="pied-copy">© 2026 · SHAREMONY</span>
    </div>
</footer>

<script src="{{ asset('js/gabarit.js') }}" defer></script>
@auth
    <script src="{{ asset('js/notifications.js') }}" defer></script>
@endauth
@stack('scripts')
</body>
</html>