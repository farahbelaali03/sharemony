@props(['objet'])
{{-- Carte d'un objet en grille (accueil) : photo, titre, ville, note, prix/jour --}}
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
        <h3>{{ $objet->titre }}</h3>
        <p class="muet">
            {{ $objet->ville }} ·
            <x-etoiles :note="$objet->note_objet" />
        </p>
        <p>
            <strong class="prix">{{ number_format((float) $objet->prix_jour, 0, ',', ' ') }} DH</strong>
            <span class="muet">/ jour</span>
        </p>
    </div>
</a>
