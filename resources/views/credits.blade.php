@extends('layouts.app')

@section('titre', 'Comment ça marche')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/accueil-royal.css') }}">
@endpush

@section('contenu')
<section class="ecran-section ecran-creme" style="padding-top: 64px;">
    <div class="conteneur" style="max-width: 780px;">
        <div class="ecran-entete" style="text-align: center; margin-bottom: 32px;">
            <h1 class="ecran-titre">Comment ça <span class="accent-script">marche</span></h1>
        </div>

        <div style="background: #FFFBF6; border: 1px solid rgba(197, 160, 89, 0.45); border-radius: 12px; padding: 32px; color: #2C0F12; line-height: 1.75;">
            <div style="display: grid; gap: 22px;">
                <div>
                    <h2 style="font-size: 1.15rem; margin-bottom: 6px; color: #54181F;">1. Trouvez votre instrument</h2>
                    <p style="margin: 0;">Parcourez les familles d'instruments ou utilisez la barre de recherche rapide pour filtrer par ville et par dates de disponibilité.</p>
                </div>

                <div>
                    <h2 style="font-size: 1.15rem; margin-bottom: 6px; color: #54181F;">2. Réservez en toute simplicité</h2>
                    <p style="margin: 0;">Consultez la fiche de l'instrument, échangez avec le propriétaire via la messagerie si besoin, puis envoyez votre demande de réservation.</p>
                </div>

                <div>
                    <h2 style="font-size: 1.15rem; margin-bottom: 6px; color: #54181F;">3. Jouez et partagez</h2>
                    <p style="margin: 0;">Une fois la demande acceptée, récupérez l'instrument à la date convenue, profitez-en et laissez un avis à la fin de la location.</p>
                </div>
            </div>

            <hr style="border: none; border-top: 1px solid rgba(197, 160, 89, 0.25); margin: 28px 0 16px;">

            <p style="font-size: 0.72rem; color: #8A7A68; margin: 0; line-height: 1.6;">
                Crédits photos (Wikimedia Commons) :
                caisse claire — Federico Cardoner (CC BY 2.0) ;
                micro — Marcel Grieder (CC BY 2.0) ;
                clavier Korg — Brandon Daniel (CC BY-SA 2.0) ;
                luthier — Kritzolina (CC BY-SA 4.0).
                Cartes : Leaflet, © les contributeurs d'OpenStreetMap.
            </p>
        </div>

        <div class="ecran-pied-action" style="margin-top: 28px; text-align: center;">
            <a class="palais-bouton palais-bouton-or" href="{{ url('/') }}">Retour à l'accueil</a>
        </div>
    </div>
</section>
@endsection