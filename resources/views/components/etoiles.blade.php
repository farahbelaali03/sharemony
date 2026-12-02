@props(['note' => null, 'nombre' => null])
{{-- Note moyenne sur 5. Une note absente s'affiche « Pas encore noté » (RG-10 : jamais saisie, toujours calculée). --}}
<span class="etoiles">
    @if ($note === null)
        <span class="muet">Pas encore noté</span>
    @else
        ★ {{ number_format((float) $note, 1, ',', '') }}
        @if ($nombre !== null)
            <small>({{ $nombre }} avis)</small>
        @endif
    @endif
</span>
