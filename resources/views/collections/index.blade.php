@extends('layouts.app')

@section('title', 'Colecciones y Sagas — '.($site['name'] ?? 'PelículasTorrent'))
@section('description', 'Explora todas las sagas y colecciones completas de películas ordenadas cronológicamente.')

@section('content')
<section class="site-shell catalog-page collections-page" x-data="collectionArchive(@js($q))">
    <header class="collections-header">
        <div class="collections-header__copy">
            <h1>Colecciones y Sagas</h1>
            <p>Franquicias completas agrupadas para explorarlas en orden cronológico.</p>
        </div>
        <span class="collections-count-pill">
            {{ number_format($collections->total()) }} {{ $collections->total() === 1 ? 'colección' : 'colecciones' }}
        </span>
    </header>

    <form action="{{ route('collections.index') }}" method="GET" class="collections-toolbar" role="search" aria-label="Buscar y ordenar colecciones">
        <div class="collections-search">
            <x-heroicon-o-magnifying-glass class="size-5 shrink-0" aria-hidden="true" />
            <label class="sr-only" for="collections-search">Buscar saga o película</label>
            <input id="collections-search"
                   type="search"
                   name="q"
                   value="{{ $q }}"
                   x-model="term"
                   placeholder="Buscar saga o película…"
                   autocomplete="off">
            <button type="button"
                    class="collections-search__clear"
                    x-show="term.length"
                    x-cloak
                    @click="clearTerm()"
                    aria-label="Limpiar búsqueda">
                <x-heroicon-o-x-mark class="size-4" aria-hidden="true" />
            </button>
        </div>

        <div class="collections-sort">
            <label class="sr-only" for="collections-sort">Ordenar colecciones</label>
            <select id="collections-sort" name="sort" @change="$el.form.submit()">
                <option value="movies" @selected($sort === 'movies')>Más películas</option>
                <option value="recent" @selected($sort === 'recent')>Estrenos recientes</option>
                <option value="name" @selected($sort === 'name')>Nombre: A–Z</option>
            </select>
        </div>

        <button type="submit" class="collections-submit">Buscar</button>

        @if($q !== '' || $sort !== 'movies')
            <a href="{{ route('collections.index') }}" class="collections-reset">Restablecer</a>
        @endif
    </form>

    @if($featuredCollection)
        @php
            $spotlightBackdrop = null;
            $spotlightFallbackBackdrop = false;

            if ($featuredCollection->backdrop_path) {
                $spotlightBackdrop = $featuredCollection->backdrop_url;
            } elseif ($backdropMovie = $featuredCollection->movies->firstWhere('backdrop_path', '!=', null)) {
                $spotlightBackdrop = $backdropMovie->backdrop_url;
            } elseif ($featuredCollection->poster_path) {
                $spotlightBackdrop = $featuredCollection->poster_url;
                $spotlightFallbackBackdrop = true;
            } elseif ($posterMovie = $featuredCollection->movies->firstWhere('poster_path', '!=', null)) {
                $spotlightBackdrop = $posterMovie->poster_url;
                $spotlightFallbackBackdrop = true;
            }

            $spotlightPosters = $featuredCollection->movies
                ->filter(fn ($movie): bool => filled($movie->poster_path))
                ->take(3)
                ->map(fn ($movie): array => [
                    'url' => $movie->poster_url,
                    'alt' => $movie->title,
                ])
                ->values();

            if ($spotlightPosters->isEmpty()) {
                $spotlightPosters = collect([[
                    'url' => $featuredCollection->poster_path ? $featuredCollection->poster_url : asset('images/no-poster.svg'),
                    'alt' => $featuredCollection->name,
                ]]);
            }

            $spotlightYearSpan = null;
            if (! empty($featuredCollection->first_movie_year)) {
                $spotlightYearSpan = $featuredCollection->latest_movie_year && $featuredCollection->latest_movie_year !== $featuredCollection->first_movie_year
                    ? $featuredCollection->first_movie_year.'–'.$featuredCollection->latest_movie_year
                    : (string) $featuredCollection->first_movie_year;
            }
        @endphp
        <aside class="collections-spotlight" aria-label="Saga destacada">
            @if($spotlightBackdrop)
                <div class="collections-spotlight__backdrop" aria-hidden="true">
                    <img @class([
                             'collections-spotlight__backdrop-img',
                             'collections-spotlight__backdrop-img--fallback' => $spotlightFallbackBackdrop,
                         ])
                         src="{{ $spotlightBackdrop }}"
                         alt=""
                         fetchpriority="high"
                         loading="eager">
                </div>
            @endif
            <div class="collections-spotlight__scrim" aria-hidden="true"></div>

            <div class="collections-spotlight__inner">
                <div class="collections-spotlight__content">
                    <span class="collections-spotlight__tag">Saga destacada</span>
                    <h2>{{ $featuredCollection->name }}</h2>

                    <div class="collections-spotlight__facts">
                        <span class="collections-fact-pill">
                            {{ $featuredCollection->movies_count }} {{ $featuredCollection->movies_count === 1 ? 'película' : 'películas' }}
                        </span>
                        @if($spotlightYearSpan)
                            <span class="collections-fact-pill">{{ $spotlightYearSpan }}</span>
                        @endif
                    </div>

                    @if($featuredCollection->overview)
                        <p class="collections-spotlight__overview">{{ $featuredCollection->overview }}</p>
                    @endif

                    <a class="collections-cta" href="{{ route('collections.show', $featuredCollection->slug) }}">
                        <span>Explorar saga</span>
                        <x-heroicon-o-arrow-right class="size-4" aria-hidden="true" />
                    </a>
                </div>

                <div class="collections-spotlight__stack" aria-hidden="true">
                    @foreach($spotlightPosters as $stackIndex => $stackPoster)
                        <div class="collections-spotlight__poster collections-spotlight__poster--{{ $stackIndex }}">
                            <img src="{{ $stackPoster['url'] }}" alt="" loading="eager">
                        </div>
                    @endforeach
                </div>
            </div>
        </aside>
    @endif

    @if($collections->isNotEmpty())
        <div class="catalog-range">
            Mostrando {{ $collections->firstItem() }}–{{ $collections->lastItem() }} de {{ number_format($collections->total()) }} {{ $collections->total() === 1 ? 'colección' : 'colecciones' }}
        </div>

        <div class="collections-grid">
            @foreach($collections as $collection)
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
                        <h2 class="collection-card__title">{{ $collection->name }}</h2>
                        @if($collection->overview)
                            <p class="collection-card__overview">{{ $collection->overview }}</p>
                        @endif
                        <span class="collection-card__footer">
                            <span>Ver orden cronológico</span>
                            <x-heroicon-o-arrow-right class="size-3.5" aria-hidden="true" />
                        </span>
                    </div>
                </a>
            @endforeach
        </div>

        <div class="collections-pagination">
            {{ $collections->links() }}
        </div>
    @else
        <div class="catalog-empty">
            <x-heroicon-o-magnifying-glass class="size-10" aria-hidden="true" />
            <h2>No encontramos colecciones</h2>
            <p>{{ $q !== '' ? 'No hay sagas o películas que coincidan con tu búsqueda. Prueba con otro término o restablece la vista.' : 'Aún no hay colecciones disponibles para explorar.' }}</p>
            <a class="series-button series-button--primary" href="{{ route('collections.index') }}">Ver todas las colecciones</a>
        </div>
    @endif
</section>
@endsection
