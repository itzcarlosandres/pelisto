@extends('layouts.app')

@section('title', $franchise->name.' — Colecciones — '.($site['name'] ?? 'PelículasTorrent'))
@section('description', $franchise->overview ?: 'Todas las películas de '.$franchise->name.' en orden cronológico.')

@section('content')
@php
    $heroBackdrop = null;
    $heroFallbackBackdrop = false;

    if ($franchise->backdrop_path) {
        $heroBackdrop = $franchise->backdrop_url;
    } elseif ($backdropMovie = $movies->firstWhere('backdrop_path', '!=', null)) {
        $heroBackdrop = $backdropMovie->backdrop_url;
    } elseif ($franchise->poster_path) {
        $heroBackdrop = $franchise->poster_url;
        $heroFallbackBackdrop = true;
    } elseif ($posterMovie = $movies->firstWhere('poster_path', '!=', null)) {
        $heroBackdrop = $posterMovie->poster_url;
        $heroFallbackBackdrop = true;
    }

    $heroPoster = $franchise->poster_path
        ? $franchise->poster_url
        : ($movies->firstWhere('poster_path', '!=', null)?->poster_url ?? asset('images/no-poster.svg'));

    $totalDuration = (int) ($sagaStats['total_duration'] ?? 0);
    $durationHours = intdiv($totalDuration, 60);
    $durationMinutes = $totalDuration % 60;
    $formattedDuration = $totalDuration > 0
        ? ($durationHours > 0 ? $durationHours.' h'.($durationMinutes > 0 ? ' '.$durationMinutes.' min' : '') : $durationMinutes.' min')
        : null;

    $yearSpan = null;
    if (! empty($sagaStats['first_year'])) {
        $yearSpan = ! empty($sagaStats['last_year']) && $sagaStats['last_year'] !== $sagaStats['first_year']
            ? $sagaStats['first_year'].' – '.$sagaStats['last_year']
            : (string) $sagaStats['first_year'];
    }

    $cardTorrentService = app(\App\Services\CardTorrentMetadataService::class);
    $movieCount = $movies->count();
@endphp

<article class="collection-detail" x-data="collectionExplorer">
    <section class="collection-hero" aria-labelledby="collection-title">
        @if($heroBackdrop)
            <div class="collection-hero__backdrop" aria-hidden="true">
                <img @class([
                         'collection-hero__backdrop-img',
                         'collection-hero__backdrop-img--fallback' => $heroFallbackBackdrop,
                     ])
                     src="{{ $heroBackdrop }}"
                     alt=""
                     fetchpriority="high"
                     loading="eager">
            </div>
        @endif
        <div class="collection-hero__shade" aria-hidden="true"></div>

        <div class="site-shell collection-hero__inner">
            <nav class="series-breadcrumb" aria-label="Ruta de navegación">
                <a href="{{ route('home') }}">Inicio</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('collections.index') }}">Colecciones</a>
                <span aria-hidden="true">/</span>
                <span>{{ $franchise->name }}</span>
            </nav>

            <a href="{{ route('collections.index') }}" class="collection-back">
                <x-heroicon-o-arrow-left class="size-4" aria-hidden="true" />
                <span>Todas las colecciones</span>
            </a>

            <div class="collection-hero__layout">
                <div class="collection-hero__poster">
                    <img src="{{ $heroPoster }}" alt="{{ $franchise->name }}" loading="eager">
                </div>

                <div class="collection-hero__copy">
                    <h1 id="collection-title">{{ $franchise->name }}</h1>

                    <div class="collection-stats">
                        <span class="collection-stat-pill">
                            <x-heroicon-o-film class="size-4" aria-hidden="true" />
                            <span>{{ $sagaStats['count'] }} {{ $sagaStats['count'] === 1 ? 'película' : 'películas' }}</span>
                        </span>
                        @if($yearSpan)
                            <span class="collection-stat-pill">{{ $yearSpan }}</span>
                        @endif
                        @if($formattedDuration)
                            <span class="collection-stat-pill">
                                <x-heroicon-o-clock class="size-4" aria-hidden="true" />
                                <span>{{ $formattedDuration }}</span>
                            </span>
                        @endif
                        @if(! is_null($sagaStats['average_rating']))
                            <span class="collection-stat-pill collection-stat-pill--rating">
                                <x-heroicon-s-star class="size-4" aria-hidden="true" />
                                <span>{{ number_format((float) $sagaStats['average_rating'], 1) }}</span>
                            </span>
                        @endif
                    </div>

                    @if($franchise->overview)
                        <p class="collection-hero__overview">{{ $franchise->overview }}</p>
                    @endif

                    <div class="collection-hero__actions">
                        <a class="series-button series-button--primary" href="{{ route('movie.show', $movies->first()) }}">
                            <x-heroicon-s-play class="size-4" aria-hidden="true" />
                            <span>Comenzar por Parte 1</span>
                        </a>

                        @if($sagaStats['qualities']->isNotEmpty())
                            <div class="collection-hero__qualities" aria-label="Calidades disponibles en la saga">
                                @foreach($sagaStats['qualities']->take(4) as $quality)
                                    <span class="collection-quality-tag">{{ $quality }}</span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="site-shell" aria-labelledby="saga-order-heading">
        <div class="collection-controls">
            <div class="collection-controls__heading">
                <h2 id="saga-order-heading">Orden cronológico de la saga</h2>
                <p>Sigue la historia desde su primer estreno hasta el desenlace.</p>
            </div>

            <div class="collection-controls__actions">
                @if($movieCount > 1)
                    <button type="button"
                            class="collection-order-btn"
                            @click="toggleOrder()"
                            :aria-pressed="order === 'desc'">
                        <x-heroicon-o-arrow-up class="size-4" aria-hidden="true" />
                        <span x-text="order === 'asc' ? 'Orden: 1 → {{ $movieCount }}' : 'Orden: {{ $movieCount }} → 1'">Orden: 1 → {{ $movieCount }}</span>
                    </button>
                @endif

                <div class="collection-view-switch" role="group" aria-label="Modo de visualización">
                    <button type="button"
                            class="collection-view-switch__btn"
                            @click="setViewMode('timeline')"
                            :aria-pressed="viewMode === 'timeline'">
                        <x-heroicon-o-bars-3 class="size-4" aria-hidden="true" />
                        <span>Cronología</span>
                    </button>
                    <button type="button"
                            class="collection-view-switch__btn"
                            @click="setViewMode('grid')"
                            :aria-pressed="viewMode === 'grid'">
                        <x-heroicon-o-squares-2x2 class="size-4" aria-hidden="true" />
                        <span>Cuadrícula</span>
                    </button>
                </div>
            </div>
        </div>

        @if($sagaStats['qualities']->count() > 1)
            <div class="collection-quality-filter" role="group" aria-label="Filtrar capítulos por calidad">
                <button type="button"
                        class="collection-quality-pill"
                        @click="setQuality('all')"
                        :aria-pressed="activeQuality === 'all'">
                    Todas
                </button>
                @foreach($sagaStats['qualities'] as $quality)
                    <button type="button"
                            class="collection-quality-pill"
                            @click="setQuality(@js($quality))"
                            :aria-pressed="activeQuality === @js($quality)">
                        {{ $quality }}
                    </button>
                @endforeach
            </div>
        @endif

        <div class="saga-timeline"
             x-show="viewMode === 'timeline'"
             :class="{ 'is-reversed': order === 'desc' }">
            @foreach($movies as $index => $sagaMovie)
                @php
                    $movieQualities = $sagaMovie->torrents
                        ->pluck('quality')
                        ->filter(fn (mixed $q): bool => is_string($q) && trim($q) !== '')
                        ->unique()
                        ->values()
                        ->all();

                    $torrentMetadata = $cardTorrentService->for($sagaMovie, $cardLanguages, $cardQualityPriorities);
                    $hasDownloads = $sagaMovie->torrents->isNotEmpty() || ((int) ($sagaMovie->active_download_links_count ?? 0)) > 0;
                    $movieRating = ((float) $sagaMovie->imdb_rating) > 0
                        ? (float) $sagaMovie->imdb_rating
                        : (((float) $sagaMovie->rating_tmdb) > 0 ? (float) $sagaMovie->rating_tmdb : null);
                @endphp
                <article class="saga-chapter"
                         data-collection-reveal
                         x-show="matchesQuality(@js($movieQualities))"
                         :style="{ order: order === 'desc' ? {{ $movieCount - $index }} : {{ $index + 1 }}, '--reveal-i': {{ min($index, 11) }} }">
                    <div class="saga-chapter__rail" aria-hidden="true">
                        <span class="saga-chapter__node">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                    </div>

                    <div class="saga-chapter__card">
                        <a class="saga-chapter__poster" href="{{ route('movie.show', $sagaMovie) }}">
                            <img src="{{ $sagaMovie->poster_path ? $sagaMovie->poster_url : asset('images/no-poster.svg') }}"
                                 alt="{{ $sagaMovie->title }}"
                                 loading="lazy"
                                 decoding="async">
                        </a>

                        <div class="saga-chapter__body">
                            <div class="saga-chapter__meta">
                                <span class="saga-chapter__part">Parte {{ $index + 1 }}</span>
                                @if($sagaMovie->release_year)
                                    <span class="saga-chapter__year">{{ $sagaMovie->release_year }}</span>
                                @endif
                                @if($sagaMovie->duration_minutes)
                                    <span class="saga-chapter__duration">
                                        <x-heroicon-o-clock class="size-3.5" aria-hidden="true" />
                                        <span>{{ $sagaMovie->duration_minutes }} min</span>
                                    </span>
                                @endif
                                @if($movieRating)
                                    <span class="saga-chapter__rating">
                                        <x-heroicon-s-star class="size-3.5" aria-hidden="true" />
                                        <span>{{ number_format($movieRating, 1) }}</span>
                                    </span>
                                @endif
                            </div>

                            <h3 class="saga-chapter__title">
                                <a href="{{ route('movie.show', $sagaMovie) }}">{{ $sagaMovie->title }}</a>
                            </h3>

                            @if($sagaMovie->original_title && $sagaMovie->original_title !== $sagaMovie->title)
                                <p class="saga-chapter__original">{{ $sagaMovie->original_title }}</p>
                            @endif

                            @if($sagaMovie->genres->isNotEmpty() || $torrentMetadata)
                                <div class="saga-chapter__tags">
                                    @foreach($sagaMovie->genres->take(3) as $genre)
                                        <span class="saga-chapter__genre">{{ $genre->name }}</span>
                                    @endforeach

                                    @if($torrentMetadata)
                                        <span class="saga-chapter__quality">
                                            {{ $torrentMetadata['quality'] }}@if($torrentMetadata['size']) ({{ $torrentMetadata['size'] }})@endif
                                        </span>
                                        @foreach($torrentMetadata['languages']->take(3) as $language)
                                            <span class="saga-chapter__lang">
                                                <x-heroicon-o-speaker-wave class="size-3" aria-hidden="true" />
                                                <span>{{ Str::upper($language->code) }}</span>
                                            </span>
                                        @endforeach
                                    @endif
                                </div>
                            @endif

                            @if($sagaMovie->synopsis)
                                <p class="saga-chapter__overview">{{ $sagaMovie->synopsis }}</p>
                            @endif

                            <div class="saga-chapter__actions">
                                <a class="series-button series-button--primary" href="{{ route('movie.show', $sagaMovie) }}">
                                    <x-heroicon-s-play class="size-4" aria-hidden="true" />
                                    <span>Ver película</span>
                                </a>
                                @if($hasDownloads)
                                    <a class="series-button series-button--secondary" href="{{ route('downloads.movie', $sagaMovie) }}">
                                        <x-heroicon-o-arrow-down-tray class="size-4" aria-hidden="true" />
                                        <span>Descargas</span>
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="saga-grid" x-show="viewMode === 'grid'" x-cloak>
            <div class="poster-grid configurable-grid" style="--grid-desktop: 6; --grid-tablet: 4; --grid-mobile: 2;">
                @foreach($movies as $index => $sagaMovie)
                    @php
                        $movieQualities = $sagaMovie->torrents
                            ->pluck('quality')
                            ->filter(fn (mixed $q): bool => is_string($q) && trim($q) !== '')
                            ->unique()
                            ->values()
                            ->all();
                    @endphp
                    <div class="saga-grid-item"
                         x-show="matchesQuality(@js($movieQualities))"
                         :style="{ order: order === 'desc' ? {{ $movieCount - $index }} : {{ $index + 1 }} }">
                        <div class="saga-grid-item__header">
                            <span>Parte {{ $index + 1 }}</span>
                            @if($sagaMovie->release_year)
                                <span>{{ $sagaMovie->release_year }}</span>
                            @endif
                        </div>
                        @include('partials.catalog-card', ['item' => $sagaMovie, 'type' => 'movie'])
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    @if($relatedCollections->isNotEmpty())
        <section class="site-shell collection-related" aria-labelledby="related-collections-heading">
            <div class="collection-related__header">
                <h2 id="related-collections-heading">Más colecciones para descubrir</h2>
                <a class="collection-related__all" href="{{ route('collections.index') }}">
                    <span>Todas las colecciones</span>
                    <x-heroicon-o-arrow-right class="size-4" aria-hidden="true" />
                </a>
            </div>

            <div class="collection-related__grid">
                @foreach($relatedCollections as $collection)
                    @php
                        $realMoviePosters = $collection->movies
                            ->filter(fn ($movie): bool => filled($movie->poster_path))
                            ->values();

                        $primaryPoster = $collection->poster_path
                            ? $collection->poster_url
                            : ($realMoviePosters->first()?->poster_url ?? asset('images/no-poster.svg'));

                        $layerPosters = $realMoviePosters->count() >= 2
                            ? $realMoviePosters
                                ->filter(fn ($movie): bool => $movie->poster_url !== $primaryPoster)
                                ->take(2)
                                ->values()
                            : collect();

                        $yearLabel = null;
                        if (! empty($collection->first_movie_year)) {
                            $yearLabel = $collection->latest_movie_year && $collection->latest_movie_year !== $collection->first_movie_year
                                ? $collection->first_movie_year.'–'.$collection->latest_movie_year
                                : (string) $collection->first_movie_year;
                        }
                    @endphp
                    <a href="{{ route('collections.show', $collection->slug) }}"
                       class="collection-card"
                       data-collection-reveal
                       style="--reveal-i: {{ min($loop->index, 11) }};">
                        <div class="collection-card__stage">
                            @if($layerPosters->has(1))
                                <div class="collection-card__layer collection-card__layer--2" aria-hidden="true">
                                    <img src="{{ $layerPosters->get(1)->poster_url }}" alt="" loading="lazy" decoding="async">
                                </div>
                            @endif
                            @if($layerPosters->has(0))
                                <div class="collection-card__layer collection-card__layer--1" aria-hidden="true">
                                    <img src="{{ $layerPosters->get(0)->poster_url }}" alt="" loading="lazy" decoding="async">
                                </div>
                            @endif

                            <div class="collection-card__frame">
                                <img src="{{ $primaryPoster }}" alt="{{ $collection->name }}" loading="lazy" decoding="async">
                                <div class="collection-card__badges">
                                    <span class="collection-card__badge">
                                        {{ $collection->movies_count }} {{ $collection->movies_count === 1 ? 'película' : 'películas' }}
                                    </span>
                                    @if($yearLabel)
                                        <span class="collection-card__badge collection-card__badge--year">{{ $yearLabel }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="collection-card__body">
                            <h3 class="collection-card__title">{{ $collection->name }}</h3>
                            <span class="collection-card__footer">
                                <span>Ver orden cronológico</span>
                                <x-heroicon-o-arrow-right class="size-3.5" aria-hidden="true" />
                            </span>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</article>
@endsection
