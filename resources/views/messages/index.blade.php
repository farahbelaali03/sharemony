@extends('layouts.app')

@section('titre', 'Messagerie')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/comptes.css') }}">
    <link rel="stylesheet" href="{{ asset('css/messages.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/messages.js') }}" defer></script>
@endpush

@section('contenu')
{{-- Maquette 17 : conversations à gauche, échange ouvert à droite --}}
<div class="conteneur messagerie-page">
    <h1>Messagerie</h1>

    <div @class(['messagerie', 'avec-conversation' => $objet])>
        <div class="conversations">
            @forelse ($conversations as $c)
                @php($active = $objet && $c->objet->id === $objet->id && $c->autre->id === $autre->id)
                <a href="{{ url('/Messages/'.$c->objet->id.'/'.$c->autre->id) }}" @class(['conversation', 'active' => $active])>
                    <span class="vignette">
                        @if ($c->objet->photos->first())
                            <img src="{{ url('/Photos/'.$c->objet->photos->first()->id) }}" alt="">
                        @endif
                    </span>
                    <span class="conversation-texte">
                        <span class="conversation-haut">
                            <strong>{{ $c->autre->surnom }}</strong>
                            <span class="muet petit">{{ $c->dernier->date_envoi->isToday() ? $c->dernier->date_envoi->format('H:i') : $c->dernier->date_envoi->translatedFormat('j M') }}</span>
                        </span>
                        <span class="muet petit conversation-objet">{{ $c->objet->titre }}</span>
                        <span class="conversation-bas">
                            <span class="muet petit apercu">{{ (int) $c->dernier->id_expediteur === (int) auth()->id() ? 'Vous : ' : '' }}{{ $c->dernier->contenu }}</span>
                            @if ($c->nonLus)<span class="point" aria-label="{{ $c->nonLus }} non lu(s)"></span>@endif
                        </span>
                    </span>
                </a>
            @empty
                <p class="muet">Aucune conversation. Pour poser une question, ouvrez une annonce et cliquez sur « Poser une question ».</p>
            @endforelse
        </div>

        <div class="card fil">
            @if ($objet)
                @php($photo = $objet->photos->first())
                <div class="fil-entete">
                    <span class="vignette">@if ($photo)<img src="{{ url('/Photos/'.$photo->id) }}" alt="">@endif</span>
                    <div class="fil-titre">
                        <h2>{{ $autre->surnom }}</h2>
                        <p class="muet petit">
                            <a class="lk" href="{{ url('/Annonces/'.$objet->id) }}">{{ $objet->titre }}</a>
                            · {{ number_format((float) $objet->prix_jour, 0, ',', ' ') }} DH / jour
                        </p>
                    </div>
                    @if ($objet->statut === 'active' && ! auth()->user()->possede($objet))
                        <a class="btn s" href="{{ url('/Reservations/reserver/'.$objet->id) }}">Réserver cet instrument</a>
                    @endif
                </div>

                {{-- messages.js demande les nouveaux messages toutes les 20 s et les ajoute en bas --}}
                <div class="fil-messages" id="fil-messages"
                     data-url-nouveaux="{{ url('/Messages/'.$objet->id.'/'.$autre->id.'/nouveaux') }}"
                     data-dernier-id="{{ $messages->last()?->id ?? 0 }}"
                     data-dernier-jour="{{ $messages->last()?->date_envoi->toDateString() }}">
                    @forelse ($messages as $message)
                        @if ($loop->first || ! $message->date_envoi->isSameDay($messages[$loop->index - 1]->date_envoi))
                            <p class="jour muet petit">{{ $message->date_envoi->isToday() ? 'Aujourd’hui' : $message->date_envoi->translatedFormat('j F Y') }}</p>
                        @endif
                        @php($deMoi = (int) $message->id_expediteur === (int) auth()->id())
                        <div @class(['bulle', 'moi' => $deMoi, 'autre' => ! $deMoi])>
                            {!! nl2br(e($message->contenu)) !!}
                            <span class="heure">{{ $message->date_envoi->format('H:i') }}</span>
                        </div>
                    @empty
                        <p class="muet vide">Posez votre question à {{ $autre->surnom }} au sujet de cette annonce.</p>
                    @endforelse
                </div>

                @if ($peutEcrire)
                    <form method="POST" action="{{ url('/Messages/'.$objet->id.'/'.$autre->id) }}" class="fil-saisie">
                        @csrf
                        <label for="contenu" class="visuellement-cache">Votre message</label>
                        <textarea id="contenu" name="contenu" class="in" rows="1" maxlength="2000" required
                                  placeholder="Écrire un message">{{ old('contenu') }}</textarea>
                        <button type="submit" class="btn">Envoyer</button>
                    </form>
                    @error('contenu')<p class="err petit fil-erreur">{{ $message }}</p>@enderror
                @else
                    <p class="muet petit fil-saisie">Cette annonce n’est plus disponible : vous ne pouvez pas commencer de conversation.</p>
                @endif
            @else
                <p class="muet vide">Choisissez une conversation.</p>
            @endif
        </div>
    </div>
</div>
@endsection
