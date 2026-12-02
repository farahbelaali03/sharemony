@props(['objet'])
{{-- Carte d'un objet en grille (accueil, maquette 01) : photo, titre + note, ville · propriétaire, prix/jour --}}
@php($photo = $objet->photos->first())
<a class="carte-objet" href="{{ url('/Annonces/'.$objet->id) }}">
    <div class="carte-objet-photo">
        @if ($photo)
            <img src="{{ url('/Photos/'.$photo->id) }}" alt="{{ $objet->titre }}" loading="lazy">
        @else
            <span class="photo-vide">Photo à venir</span>
        @endif
    </div>
    <div class="carte-objet-corps">
        <div class="carte-objet-titre">
            <h3>{{ $objet->titre }}</h3>
            @if ($objet->note_objet !== null)
                <span class="carte-objet-note"><span class="etoile">★</span> {{ number_format((float) $objet->note_objet, 1, ',', '') }}</span>
            @endif
        </div>
        <p class="muet petit">
            {{ $objet->ville }} · {{ $objet->partenaire?->surnom }}
            @if ($objet->note_partenaire !== null)<span class="etoile">★</span> {{ number_format((float) $objet->note_partenaire, 1, ',', '') }}@endif
        </p>
        <p>
            <strong class="prix">{{ number_format((float) $objet->prix_jour, 0, ',', ' ') }} DH</strong>
            <span class="muet">/ jour</span>
        </p>
    </div>
</a>
