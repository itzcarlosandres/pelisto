@php
    $isSeries = $type === 'series' || $item instanceof \App\Models\Series;
    $isDoc = $isSeries && $item->relationLoaded('genres') && $item->genres->contains('slug', 'documental');
    $typeVariant = $isDoc ? 'doc' : ($isSeries ? 'series' : 'movie');
    $isHot = $isSeries
        ? in_array((int) $item->id, $hotSeriesIds ?? [], true)
        : in_array((int) $item->id, $hotMovieIds ?? [], true);
    $year = $isSeries ? $item->first_air_year : $item->release_year;
    $rating = $item->imdb_rating ?: $item->rating_tmdb;
    $seasonsCount = $isSeries ? max(1, (int) $item->number_of_seasons) : 0;

    $communityAvg = $item->ratings_avg_score ? round((float) $item->ratings_avg_score, 1) : null;
    $communityCount = (int) ($item->ratings_count ?? 0);
    $userRating = auth()->check() && $item->relationLoaded('ratings')
        ? $item->ratings->first()?->score
        : null;
    $displayRating = $userRating
        ? 'Tú: '.$userRating
        : ($communityCount > 0 ? number_format((float) $communityAvg, 1) : ($rating ? number_format((float) $rating, 1) : null));

    $torrentMetadata = app(\App\Services\CardTorrentMetadataService::class)->for($item, $cardLanguages, $cardQualityPriorities);
    $torrentMetadataLabel = $torrentMetadata
        ? 'Disponible en '.$torrentMetadata['quality']
            .($torrentMetadata['size'] ? ' · '.$torrentMetadata['size'] : '')
            .($torrentMetadata['languages']->isNotEmpty() ? ' · Audio: '.$torrentMetadata['languages']->pluck('name')->join(', ') : '')
        : null;
@endphp
<article class="poster-entry poster-entry--{{ $typeVariant }}">
    <a class="poster-card poster-card--{{ $typeVariant }}" href="{{ route($isSeries ? 'series.show' : 'movie.show', $item->slug) }}">
        <div class="poster-card__image @if($item->poster_path) is-loading @endif">
            @if($item->poster_path)
                <img src="{{ $item->poster_url }}" alt="{{ $item->title }}" width="300" height="450" loading="lazy" decoding="async" onload="this.parentElement.classList.remove('is-loading')" onerror="this.parentElement.classList.remove('is-loading')">
            @else
                <div class="poster-card__fallback" aria-hidden="true">
                    <svg class="size-9" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 11v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8Z"/>
                        <path d="m4 11 1.5-5.2A2 2 0 0 1 7.4 4.3l11.2-1.8a1.5 1.5 0 0 1 1.7 1.2l.4 2.5L4 11Z"/>
                        <path d="m9 4.1 2.2 5.2M14.5 3.2l2.2 5.2"/>
                    </svg>
                    <span>{{ $item->title }}</span>
                </div>
            @endif

            <div class="poster-card__top">
                @if($displayRating)
                    <span @class([
                        'poster-card__pill',
                        'poster-card__pill--rating',
                        'poster-card__pill--user' => (bool) $userRating,
                        'poster-card__pill--community' => ! $userRating && $communityCount > 0,
                    ]) title="Valoración {{ $displayRating }}">
                        <x-heroicon-s-star class="size-3" aria-hidden="true" />
                        <span>{{ $displayRating }}</span>
                    </span>
                @else
                    <span></span>
                @endif

                @if($isHot || $isDoc || $isSeries)
                    <div class="poster-card__top-right">
                        @if($isHot)
                            <span class="poster-card__pill poster-card__pill--hot" title="Tendencia por vistas y descargas">
                                <svg class="size-3" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M12.963 2.286a.75.75 0 0 0-1.071-.136 9.742 9.742 0 0 0-3.539 6.176 7.547 7.547 0 0 1-1.705-1.715.75.75 0 0 0-1.152-.082A9 9 0 1 0 15.68 4.534a7.46 7.46 0 0 1-2.717-2.248ZM15.75 14.25a3.75 3.75 0 1 1-7.313-1.172c.628.465 1.35.81 2.133 1a5.99 5.99 0 0 1 1.925-3.546 3.75 3.75 0 0 1 3.255 3.718Z" clip-rule="evenodd" />
                                </svg>
                                <span>HOT</span>
                            </span>
                        @endif
                        @if($isDoc)
                            <span class="poster-card__pill poster-card__pill--doc">
                                <x-heroicon-o-book-open class="size-3" aria-hidden="true" />
                                <span>Documental</span>
                            </span>
                        @elseif($isSeries)
                            <span class="poster-card__pill poster-card__pill--seasons" title="{{ $seasonsCount }} {{ $seasonsCount === 1 ? 'temporada' : 'temporadas' }}">{{ $seasonsCount }} {{ $seasonsCount === 1 ? 'Temp.' : 'Temps.' }}</span>
                        @endif
                    </div>
                @endif
            </div>

            <div class="poster-card__play" aria-hidden="true">
                <span class="poster-card__play-btn">
                    <svg class="size-11" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M7.5 5.653c0-1.427 1.529-2.33 2.779-1.643l11.54 6.347c1.295.712 1.295 2.573 0 3.286L10.28 19.99c-1.25.687-2.779-.217-2.779-1.643V5.653Z"/>
                    </svg>
                </span>
            </div>

            @if($torrentMetadata)
                @if($torrentMetadata['languages']->isNotEmpty())
                    <div class="poster-card__langs-bar" @if($torrentMetadataLabel) aria-label="{{ $torrentMetadataLabel }}" @endif>
                        @foreach($torrentMetadata['languages']->take(3) as $language)
                            @php
                                $langCode = strtolower((string) $language->code);
                            @endphp
                            <span class="poster-card__lang-chip" title="{{ $language->name }}">
                                <span aria-hidden="true" @class([
                                    'poster-card__flag',
                                    'poster-card__flag--mx' => $langCode === 'lat',
                                    'poster-card__flag--es' => $langCode === 'cas',
                                    'poster-card__flag--us' => $langCode === 'eng',
                                ])>@unless(in_array($langCode, ['lat', 'cas', 'eng'], true)){{ $language->flag }}@endunless</span>
                                <span>{{ Str::upper($language->code) }}</span>
                            </span>
                        @endforeach
                    </div>
                @endif

                @php
                    $qualitySlug = Str::slug((string) $torrentMetadata['quality']);
                    $qualityColor = ($cardQualityColors ?? [])[$torrentMetadata['quality']] ?? null;
                    $qualityClass = $qualityColor
                        ? 'poster-card__quality--color-'.Str::slug((string) $qualityColor)
                        : 'poster-card__quality--'.$qualitySlug;
                @endphp
                <div class="poster-card__specs">
                    <div class="poster-card__quality-group">
                        <strong class="poster-card__quality {{ $qualityClass }}">{{ $torrentMetadata['quality'] }}</strong>
                        @if($torrentMetadata['size'])
                            <span class="poster-card__size">{{ $torrentMetadata['size'] }}</span>
                        @endif
                    </div>
                </div>
            @endif
        </div>

        <div class="poster-card__body">
            <h3>{{ $item->title }}</h3>
            <p class="poster-card__meta">
                <span>{{ $year ?: 'Sin año' }}</span>
                @unless($isDoc)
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
                @endunless
                @if($torrentMetadata)
                    <span class="poster-card__mobile-quality">{{ $torrentMetadata['quality'] }}@if($torrentMetadata['size']) · {{ $torrentMetadata['size'] }}@endif</span>
                @endif
            </p>
        </div>
    </a>
</article>
