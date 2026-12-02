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
    // Gabarit commun (maquette D00) : le menu dépend du rôle de l'utilisateur connecté.
    $utilisateur = auth()->user();
    $role = $utilisateur?->role;

    $liensPartenaire = [
        ['Mes annonces', '/Objets/mesAnnonces', 'Objets/mesAnnonces*'],
        ['Demandes reçues', '/Reservations/demandes', 'Reservations/demandes*'],
        ['Messagerie', '/Messages', 'Messages*'],
    ];

    $liens = match ($role) {
        'client' => [
            ['Rechercher', '/Recherche', 'Recherche*'],
            ['Mes réservations', '/Reservations/mesReservations', 'Reservations/mes*'],
            ['Messagerie', '/Messages', 'Messages*'],
            ['Alertes', '/Abonnements', 'Abonnements*'],
        ],
        'partenaire' => $liensPartenaire,
        'admin' => array_merge($liensPartenaire, [['Administration', '/Admin', 'Admin*']]),
        default => [
            ['Rechercher', '/Recherche', 'Recherche*'],
            ['Proposer un instrument', '/Objets/ajouter', 'Objets/ajouter*'],
        ],
    };

    $peutPublier = in_array($role, ['partenaire', 'admin'], true);
    $nonLues = $notificationsNonLues ?? 0;
@endphp

<header class="entete">
    <div class="conteneur entete-interieur">
        <a class="logo" href="{{ url('/') }}" aria-label="Sharemony, accueil">
            <img src="{{ asset('images/logo.svg') }}" alt="" width="25" height="40">
            <span class="logo-texte">share<span>mony</span></span>
        </a>

        <button type="button" class="menu-bouton" id="menu-bouton" aria-controls="menu-principal"
                aria-expanded="false" aria-label="Ouvrir le menu">☰</button>

        <nav class="menu" id="menu-principal" aria-label="Navigation principale">
            <div class="menu-liens">
                @foreach ($liens as $lien)
                    <a href="{{ url($lien[1]) }}" @class(['actif' => request()->is($lien[2])])>{{ $lien[0] }}</a>
                @endforeach
            </div>

            <div class="menu-compte">
                @guest
                    <a href="{{ url('/Utilisateurs/connexion') }}">Se connecter</a>
                    <a class="bouton bouton-plein bouton-petit" href="{{ url('/Utilisateurs/inscription') }}">S'inscrire</a>
                @else
                    <a class="icone-lien" href="{{ url('/Messages') }}" aria-label="Messagerie">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                    </a>
                    <a class="icone-lien" href="{{ url('/Notifications') }}" aria-label="Notifications">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10 21a2 2 0 0 0 4 0"/></svg>
                        @if ($nonLues > 0)<span class="pastille" aria-label="{{ $nonLues }} non lues"></span>@endif
                    </a>
                    <a class="compte-nom" href="{{ url('/Utilisateurs/profil') }}">{{ $utilisateur->surnom }}</a>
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

<main class="contenu">
    @if (session('succes'))
        <div class="conteneur"><x-alerte type="succes">{{ session('succes') }}</x-alerte></div>
    @endif
    @if (session('erreur'))
        <div class="conteneur"><x-alerte type="erreur">{{ session('erreur') }}</x-alerte></div>
    @endif

    @yield('contenu')
</main>

<footer class="pied">
    <div class="conteneur pied-interieur">
        <span>Chaque instrument mérite d'être joué.</span>
        <span class="pied-liens">
            <a href="{{ url('/Recherche') }}">Rechercher</a>
            <a href="{{ url('/Objets/ajouter') }}">Proposer un instrument</a>
            <a href="{{ asset('CREDITS-PHOTOS.txt') }}">Crédits photos</a>
        </span>
        <span>© 2026 · ENSA Tétouan</span>
    </div>
</footer>

<script src="{{ asset('js/gabarit.js') }}" defer></script>
@stack('scripts')
</body>
</html>
