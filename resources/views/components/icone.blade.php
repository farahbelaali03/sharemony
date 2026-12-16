@props(['nom', 'taille' => 18])

@switch($nom)
    @case('menu')
        <svg {{ $attributes->merge(['class' => 'icone-svg icone-menu']) }} width="{{ $taille }}" height="{{ $taille }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" aria-hidden="true">
            <line x1="4" y1="7" x2="20" y2="7"/><line x1="4" y1="12" x2="20" y2="12"/><line x1="4" y1="17" x2="20" y2="17"/>
        </svg>
        @break

    @case('fermer')
        <svg {{ $attributes->merge(['class' => 'icone-svg icone-fermer']) }} width="{{ $taille }}" height="{{ $taille }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" aria-hidden="true">
            <line x1="6" y1="6" x2="18" y2="18"/><line x1="18" y1="6" x2="6" y2="18"/>
        </svg>
        @break

    @case('etoile')
        <svg {{ $attributes->merge(['class' => 'icone-svg']) }} width="{{ $taille }}" height="{{ $taille }}" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M12 2.5l2.9 5.88 6.49.94-4.7 4.58 1.11 6.46L12 17.3l-5.8 3.06 1.11-6.46-4.7-4.58 6.49-.94L12 2.5z"/>
        </svg>
        @break

    @case('fleche')
        <svg {{ $attributes->merge(['class' => 'icone-svg']) }} width="{{ $taille }}" height="{{ $taille }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <line x1="5" y1="12" x2="19" y2="12"/><polyline points="13 6 19 12 13 18"/>
        </svg>
        @break

    @case('filtre')
        <svg {{ $attributes->merge(['class' => 'icone-svg']) }} width="{{ $taille }}" height="{{ $taille }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <line x1="4" y1="6" x2="20" y2="6"/><line x1="7" y1="12" x2="17" y2="12"/><line x1="10" y1="18" x2="14" y2="18"/>
        </svg>
        @break

    @case('localisation')
        <svg {{ $attributes->merge(['class' => 'icone-svg']) }} width="{{ $taille }}" height="{{ $taille }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M12 21s-6-5.33-6-10a6 6 0 1 1 12 0c0 4.67-6 10-6 10z"/><circle cx="12" cy="11" r="2.2"/>
        </svg>
        @break
@endswitch