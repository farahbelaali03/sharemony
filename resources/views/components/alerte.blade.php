@props(['type' => 'info'])
{{-- Message de confirmation ou d'erreur (types : succes, erreur, info) --}}
<div class="alerte alerte-{{ $type }}" role="{{ $type === 'erreur' ? 'alert' : 'status' }}">
    {{ $slot }}
</div>
