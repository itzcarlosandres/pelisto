@props([
    'item',
    'type',
    'userRating' => null,
])

@php
    $average = $item->ratings_avg_score ? round((float) $item->ratings_avg_score, 1) : null;
    $count = (int) ($item->ratings_count ?? 0);
@endphp

@auth
    <div {{ $attributes->merge(['class' => 'detail-rating']) }} x-data="mediaRating({ endpoint: @js(route('account.ratings.store', ['type' => $type, 'media' => $item->id])), value: @js($userRating), average: @js($average), count: @js($count) })">
        <span class="detail-rating__label">Tu valoración</span>
        <div class="detail-rating__control" role="radiogroup" aria-label="Califica {{ $item->title }} de una a cinco estrellas" @mouseleave="hover = null">
            @for ($star = 1; $star <= 5; $star++)
                <button type="button" class="detail-rating__button" :class="{ 'is-filled': (hover ?? value ?? 0) >= {{ $star }}, 'is-saving': saving, 'is-celebrating': celebrating === {{ $star }} }" :aria-checked="value === {{ $star }}" aria-label="{{ $star }} {{ $star === 1 ? 'estrella' : 'estrellas' }}" role="radio" @mouseenter="hover = {{ $star }}" @focus="hover = {{ $star }}" @blur="hover = null" @click="rate({{ $star }})" :disabled="saving"><x-heroicon-s-star /></button>
            @endfor
        </div>
        <span class="detail-rating__community" x-text="communityLabel()"></span>
        <p class="detail-rating__feedback" aria-live="polite" x-text="message" x-show="message" x-cloak></p>
    </div>
@else
    <div {{ $attributes->merge(['class' => 'detail-rating detail-rating--guest']) }}>
        <span class="detail-rating__label">Tu valoración</span>
        <a class="detail-rating__guest-stars" href="{{ route('login', ['return' => request()->getRequestUri()]) }}" aria-label="Accede para calificar {{ $item->title }}">@for ($star = 1; $star <= 5; $star++)<x-heroicon-o-star />@endfor</a>
        <a class="detail-rating__login" href="{{ route('login', ['return' => request()->getRequestUri()]) }}">Accede para calificar</a>
        <span class="detail-rating__community">{{ $count ? number_format((float) $average, 1).' / 5 · '.$count.' '.($count === 1 ? 'valoración' : 'valoraciones') : 'Aún no hay valoraciones' }}</span>
    </div>
@endauth
