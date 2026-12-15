@php
    $isSeries = $type === 'series';
    $year = $isSeries ? $item->first_air_year : $item->release_year;
    $rating = $item->imdb_rating ?: $item->rating_tmdb;
    $downloadsCount = $item->relationLoaded('torrents') ? (int) $item->torrents->sum('downloads_count') : 0;
    $isHot = (bool) $item->is_featured || (int) $item->views_count >= 150 || $downloadsCount >= 15;

    $communityAvg = $item->ratings_avg_score ? round((float) $item->ratings_avg_score, 1) : null;
    $communityCount = (int) ($item->ratings_count ?? 0);
    $userRating = auth()->check() && $item->relationLoaded('ratings')
        ? $item->ratings->first()?->score
        : null;

    $torrentMetadata = app(\App\Services\CardTorrentMetadataService::class)->for($item, $cardLanguages, $cardQualityPriorities);
    $torrentMetadataLabel = $torrentMetadata
        ? 'Disponible en '.$torrentMetadata['quality']
            .($torrentMetadata['size'] ? ' · '.$torrentMetadata['size'] : '')
            .($torrentMetadata['languages']->isNotEmpty() ? ' · Audio: '.$torrentMetadata['languages']->pluck('name')->join(', ') : '')
        : null;
@endphp
<article class="poster-entry"><a class="poster-card" href="{{ route($isSeries ? 'series.show' : 'movie.show', $item->slug) }}">
    <div class="poster-card__image @if($item->poster_path) is-loading @endif">
        @if($item->poster_path)<img src="{{ $item->poster_url }}" alt="" width="300" height="450" loading="lazy" decoding="async" onload="this.parentElement.classList.remove('is-loading')" onerror="this.parentElement.classList.remove('is-loading')">@else<div class="poster-card__fallback" aria-hidden="true"><x-heroicon-o-film class="size-8" /><span>{{ $item->title }}</span></div>@endif
        <div class="poster-card__badges">
            @if($userRating)
                <span class="poster-card__rating poster-card__rating--user" title="Tu valoración: {{ $userRating }}/5 estrellas"><x-heroicon-s-star class="size-3" />Tú: {{ $userRating }}★</span>
            @endif
            @if($communityCount > 0 && (!$userRating || $communityCount > 1))
                <span class="poster-card__rating poster-card__rating--community" title="Valoración de la comunidad: {{ number_format((float) $communityAvg, 1) }}/5 ({{ $communityCount }} {{ $communityCount === 1 ? 'voto' : 'votos' }})"><x-heroicon-s-star class="size-3" />{{ number_format((float) $communityAvg, 1) }}@if(!$userRating)<small>({{ $communityCount }})</small>@endif</span>
            @endif
            @if($rating && (!$userRating || $communityCount === 0))
                <span class="poster-card__rating poster-card__rating--external" title="Calificación IMDb / TMDb: {{ $rating }}"><x-heroicon-s-star class="size-3" />{{ $rating }}</span>
            @endif
        </div>
        @if($isHot)<span class="poster-card__hot" aria-label="Título popular"><x-heroicon-s-fire class="size-3" />Hot</span>@endif
        @if($torrentMetadata || $isSeries)
            <div class="poster-card__torrent" @if($torrentMetadata) aria-label="{{ $torrentMetadataLabel }}" @endif>
                @if($isSeries)
                    <span class="poster-card__seasons" title="{{ $item->number_of_seasons }} {{ $item->number_of_seasons === 1 ? 'temporada' : 'temporadas' }}"><x-heroicon-o-rectangle-stack class="size-3" />{{ $item->number_of_seasons }} {{ $item->number_of_seasons === 1 ? 'Temporada' : 'Temporadas' }}</span>
                @endif
                @if($torrentMetadata)
                    @php
                        $qualitySlug = Str::slug((string) $torrentMetadata['quality']);
                        $qualityColor = ($cardQualityColors ?? [])[$torrentMetadata['quality']] ?? null;
                        $qualityClass = $qualityColor
                            ? 'poster-card__quality--color-'.Str::slug((string) $qualityColor)
                            : 'poster-card__quality--'.$qualitySlug;
                    @endphp
                    <span class="poster-card__torrent-primary"><x-heroicon-o-speaker-wave class="size-3" /><strong class="poster-card__quality {{ $qualityClass }}">{{ $torrentMetadata['quality'] }}</strong>@if($torrentMetadata['size'])<span>{{ $torrentMetadata['size'] }}</span>@endif</span>
                    @if($torrentMetadata['languages']->isNotEmpty())<span class="poster-card__torrent-languages">@foreach($torrentMetadata['languages'] as $language)<span title="{{ $language->name }}"><span aria-hidden="true" @class(['poster-card__flag', 'poster-card__flag--mx' => $language->code === 'lat', 'poster-card__flag--es' => $language->code === 'cas', 'poster-card__flag--us' => $language->code === 'eng'])>@unless(in_array($language->code, ['lat', 'cas', 'eng'], true)){{ $language->flag }}@endunless</span><b>{{ Str::upper($language->code) }}</b></span>@endforeach</span>@endif
                @endif
            </div>
        @endif
        <div class="poster-card__play" aria-hidden="true">
            <span class="poster-card__play-btn">
                <x-heroicon-s-play class="size-11" />
            </span>
        </div>
    </div>
    <h3>{{ $item->title }}</h3>
    <p>
        <span>{{ $year ?: 'Sin año' }}</span>
        @if($userRating)
            <span class="poster-card__meta-rating poster-card__meta-rating--user" title="Tu valoración: {{ $userRating }}/5 estrellas"><x-heroicon-s-star class="size-3 inline-block" /> Tú: {{ $userRating }}/5</span>
        @elseif($communityCount > 0)
            <span class="poster-card__meta-rating poster-card__meta-rating--community" title="{{ $communityCount }} {{ $communityCount === 1 ? 'valoración' : 'valoraciones' }}"><x-heroicon-s-star class="size-3 inline-block" /> {{ number_format((float) $communityAvg, 1) }}/5</span>
        @endif
        @unless($isSeries)<span>Película</span>@endunless
    </p>
</a>
</article>
