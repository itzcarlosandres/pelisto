@php
    $isSeries = ($item['type'] ?? 'movie') === 'series';
    $typeVariant = $isSeries ? 'series' : 'movie';
@endphp
<article class="poster-entry poster-entry--{{ $typeVariant }}">
    <a class="poster-card poster-card--{{ $typeVariant }}" href="{{ $item['url'] }}">
        <div class="poster-card__image is-loading">
            <img src="{{ $item['poster_url'] }}" alt="{{ $item['title'] }}" width="300" height="450" loading="lazy" decoding="async" onload="this.parentElement.classList.remove('is-loading')" onerror="this.parentElement.classList.remove('is-loading')">

            <div class="poster-card__top">
                @if(! empty($item['rating']))
                    <span class="poster-card__pill poster-card__pill--rating" title="Valoración TMDb {{ $item['rating'] }}">
                        <x-heroicon-s-star class="size-3" aria-hidden="true" />
                        <span>{{ $item['rating'] }}</span>
                    </span>
                @else
                    <span></span>
                @endif

                @if(! empty($item['available']))
                    <span class="poster-card__pill poster-card__pill--available">¡Disponible!</span>
                @else
                    <span class="poster-card__pill poster-card__pill--upcoming">{{ $item['release_label'] }}</span>
                @endif
            </div>

            <div class="poster-card__play" aria-hidden="true">
                <span class="poster-card__play-btn">
                    <svg class="size-11" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M7.5 5.653c0-1.427 1.529-2.33 2.779-1.643l11.54 6.347c1.295.712 1.295 2.573 0 3.286L10.28 19.99c-1.25.687-2.779-.217-2.779-1.643V5.653Z"/>
                    </svg>
                </span>
            </div>
        </div>

        <div class="poster-card__body">
            <h3>{{ $item['title'] }}</h3>
            <p class="poster-card__meta">
                <span>{{ $item['year'] }}</span>
                <span class="poster-card__dot" aria-hidden="true"></span>
                <span class="poster-card__type poster-card__type--{{ $typeVariant }}">
                    @if($isSeries)
                        <x-heroicon-o-rectangle-stack class="size-3.5" aria-hidden="true" />
                        <span>Serie</span>
                    @else
                        <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="5" width="18" height="14" rx="2.5"/>
                            <path d="m10 9.5 5 2.5-5 2.5v-5Z" fill="currentColor" stroke="none"/>
                        </svg>
                        <span>Película</span>
                    @endif
                </span>
            </p>
        </div>
    </a>
</article>
