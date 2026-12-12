<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('titre')@yield('titre') · @endif{{ config('app.name', 'Sharemony') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600&family=Inter:wght@400;500;600&display=swap">
    <link rel="icon" href="{{ asset('images/logo.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('css/sharemony.css') }}">
    @stack('styles')
</head>
<body>
@php
    // Gabarit commun (maquette D00) : un seul menu pour tout compte connecté,
    // car un même membre peut louer (client) et publier (partenaire).
    $utilisateur = auth()->user();
    $role = $utilisateur?->role;

    $liensAccueil = request()->is('/') ? [
        ['Rechercher vite', '#barre-recherche', ''],
        ['Familles', '#familles', ''],
        ['À la une', '#a-la-une', ''],
    ] : [];

    $liensMembre = [
        ['Rechercher', '/Recherche', 'Recherche*'],
        ['Mes réservations', '/Reservations/mesReservations', 'Reservations/mes*'],
        ['Mes annonces', '/Objets/mesAnnonces', 'Objets/mesAnnonces*'],
        ['Demandes reçues', '/Reservations/demandes', 'Reservations/demandes*'],
        ['Messagerie', '/Messages', 'Messages*'], // Chaimaa, EF-20
        ['Alertes', '/Abonnements', 'Abonnements*'], // Chaimaa, EF-22
    ];

    $liens = match ($role) {
        'membre' => array_merge($liensAccueil, $liensMembre),
        'admin' => array_merge($liensAccueil, [
            ['Rechercher', '/Recherche', 'Recherche*'],
            ['Administration', '/Admin', 'Admin*'],
        ]),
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
            <img src="{{ asset('images/logo.svg') }}" alt="" width="25" height="40">
            <span class="logo-texte">share<span>mony</span></span>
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
            </div>

            <div class="menu-compte">
                @guest
                    <a href="{{ url('/Utilisateurs/connexion') }}">Se connecter</a>
                    <a class="bouton bouton-plein bouton-petit" href="{{ url('/Utilisateurs/inscription') }}">S'inscrire</a>
                @else
                    {{-- Cloche des notifications (Chaimaa, EF-21, BA-04) : nombre de notifications non lues --}}
                    @php($nbNonLues = $utilisateur->notifications()->where('lue', false)->count())
                    <a class="icone-lien" id="cloche-notifs" href="{{ url('/Notifications') }}"
                       data-url-non-lues="{{ url('/Notifications/nonLues') }}"
                       aria-label="Notifications{{ $nbNonLues ? ', '.$nbNonLues.' non lue'.($nbNonLues > 1 ? 's' : '') : '' }}">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9a6 6 0 0 1 12 0c0 6 2 7 2 7H4s2-1 2-7"/><path d="M10 20a2 2 0 0 0 4 0"/></svg>
                        @if ($nbNonLues)<span class="pastille" aria-hidden="true">{{ $nbNonLues > 9 ? '9+' : $nbNonLues }}</span>@endif
                    </a>
                    <a class="compte-nom" href="{{ route('profil') }}">Mon profil</a>
                    @if ($peutPublier)
                        <a class="bouton bouton-plein bouton-petit" href="{{ url('/Objets/ajouter') }}">+ Publier</a>
                    @endif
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
    <div class="conteneur pied-interieur">
        <span>Chaque instrument mérite d'être joué.</span>
        <span class="pied-liens">
            <a href="{{ url('/Recherche') }}">Rechercher</a>
            @if (! $utilisateur?->estAdmin())
                <a href="{{ url('/Objets/ajouter') }}">Proposer un instrument</a>
            @endif
            <a href="{{ asset('CREDITS-PHOTOS.txt') }}">Crédits photos</a>
        </span>
        <span>© 2026 · Sharemony</span>
    </div>
</footer>

<script src="{{ asset('js/gabarit.js') }}" defer></script>
@auth
    <script src="{{ asset('js/notifications.js') }}" defer></script>
@endauth
@stack('scripts')
</body>
</html>