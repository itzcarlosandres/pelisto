@extends('layouts.app')
@section('title', "{$series->title} — Temporadas y capítulos - PelículasTorrent")
@section('description', Str::limit(strip_tags($series->synopsis ?? "Explora los capítulos de {$series->title}."), 155))

@section('content')
<article class="series-detail">
    <section class="series-hero" aria-labelledby="series-title">
        <img @class(['series-hero__image', 'series-hero__image--fallback' => !$series->backdrop_path && $series->poster_path]) src="{{ $series->backdrop_url }}" alt="" fetchpriority="high" onerror="this.src='{{ $series->poster_url }}'; this.classList.add('series-hero__image--fallback');">
        <div class="series-hero__shade"></div>
        <div class="series-shell series-hero__inner">
            <nav class="series-breadcrumb" aria-label="Ruta de navegación">
                <a href="{{ route('home') }}">Inicio</a><span aria-hidden="true">/</span><a href="{{ route('series.index') }}">Series</a><span aria-hidden="true">/</span><span>{{ $series->title }}</span>
            </nav>
            <div class="series-hero__copy">
                <h1 id="series-title">{{ $series->title }}</h1>
                <div class="series-facts">
                    @if($series->imdb_rating || $series->rating_tmdb)
                        <span class="series-rating"><x-heroicon-s-star class="size-4" /> {{ $series->imdb_rating ?: $series->rating_tmdb }} <small>{{ $series->imdb_rating ? 'IMDb' : 'TMDB' }}</small></span>
                    @endif
                    @if($series->first_air_year)<span>{{ $series->first_air_year }}{{ $series->end_year && $series->end_year !== $series->first_air_year ? '–'.$series->end_year : '' }}</span>@endif
                    <span>{{ $series->number_of_seasons }} {{ $series->number_of_seasons === 1 ? 'temporada' : 'temporadas' }}</span>
                    <span class="series-status">{{ $series->status === 'ended' ? 'Finalizada' : ($series->status === 'returning' ? 'En emisión' : 'Serie de TV') }}</span>
                </div>
                @if($series->synopsis)<p class="series-hero__synopsis">{{ $series->synopsis }}</p>@endif
                @include('partials.detail-torrent-metadata', ['media' => $series])
                <x-detail-rating :item="$series" type="series" :user-rating="$userRating" />
                <div class="series-hero__actions">
                    @include('partials.save-button', ['item' => $series, 'type' => 'series', 'compact' => false])
                    <a class="series-button series-button--primary" href="#episodios"><x-heroicon-o-rectangle-stack class="size-5" /> Explorar capítulos</a>
                    <a class="series-button series-button--secondary" href="{{ route('downloads.series', $series) }}"><x-heroicon-o-arrow-down-tray class="size-5" /> Ver descargas</a>
                    @if($series->trailer_youtube_id)
                        <a class="series-button series-button--secondary" href="https://www.youtube.com/watch?v={{ $series->trailer_youtube_id }}" target="_blank" rel="noopener noreferrer"><x-heroicon-o-play class="size-5" /> Ver tráiler <span class="sr-only">(abre en otra pestaña)</span></a>
                    @endif
                </div>
            </div>
        </div>
    </section>
    <div class="series-shell series-body series-body--with-sidebar">
        <section id="episodios" class="series-episodes" aria-labelledby="episodes-heading" x-data="{ activeSeason: {{ $series->seasons->first()?->id ?? 0 }}, expandedEpisode: null }">
            @include('partials.telegram-cta')
            <div class="series-section-heading">
                <h2 id="episodes-heading">Temporadas y capítulos</h2>
                @if($series->seasons->isNotEmpty())
                    <label class="series-season-select"><span class="sr-only">Seleccionar temporada</span>
                        <select x-model.number="activeSeason" @change="expandedEpisode = null">
                            @foreach($series->seasons as $season)<option value="{{ $season->id }}">{{ $season->name ?: 'Temporada '.$season->season_number }}</option>@endforeach
                        </select>
                    </label>
                @endif
            </div>
            @forelse($series->seasons as $season)
                <div x-show="activeSeason === {{ $season->id }}" @if(!$loop->first) x-cloak @endif>
                    <div class="series-season-intro">
                        <div><h3>{{ $season->name ?: 'Temporada '.$season->season_number }}</h3><p>{{ $season->episodes->count() }} capítulos @if($season->air_date) · {{ $season->air_date->format('Y') }} @endif</p></div>
                        <span>Selecciona un capítulo para ver sus enlaces.</span>
                    </div>
                    @if($season->overview)<p class="series-season-overview">{{ $season->overview }}</p>@endif
                    @php($seasonPacks = $season->torrents->whereNull('episode_id'))
                    @if($seasonPacks->isNotEmpty())
                        <div class="series-pack">
                            <x-heroicon-o-arrow-down-tray class="size-5 shrink-0" />
                            <div><strong>Temporada completa</strong><p>Todos los capítulos en un solo pack.</p></div>
                            <div class="series-downloads">
                                @foreach($seasonPacks as $torrent)
                                    <a href="{{ route('downloads.series', ['series' => $series, 'temporada' => $season->id]) }}#enlace-{{ $torrent->id }}" class="series-download">{{ $torrent->quality }} <x-heroicon-o-arrow-right class="size-4" /><span>Ver enlaces</span></a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                    <div class="series-episode-list">
                        @forelse($season->episodes as $episode)
                            @php($epQualities = $episode->torrents->pluck('quality')->filter()->unique()->values())
                            <div class="series-episode" :class="{ 'is-expanded': expandedEpisode === {{ $episode->id }} }">
                                <button class="series-episode__trigger" type="button" @click="expandedEpisode = expandedEpisode === {{ $episode->id }} ? null : {{ $episode->id }}" :aria-expanded="expandedEpisode === {{ $episode->id }}" aria-controls="episode-panel-{{ $episode->id }}" id="episode-trigger-{{ $episode->id }}">
                                    <span class="series-episode__image">
                                        <img src="{{ $episode->still_url }}" alt="" loading="lazy">
                                        <span class="series-episode__ep-badge">E{{ str_pad($episode->episode_number, 2, '0', STR_PAD_LEFT) }}</span>
                                    </span>
                                    <span class="series-episode__info">
                                        <span class="series-episode__head">
                                            <span class="series-episode__title">{{ $episode->name }}</span>
                                            @if($epQualities->isNotEmpty())
                                                <span class="series-episode__qualities">
                                                    @foreach($epQualities->take(3) as $q)
                                                        <span class="series-episode__q-pill">{{ $q }}</span>
                                                    @endforeach
                                                </span>
                                            @endif
                                        </span>
                                        <span class="series-episode__meta">
                                            <span>Cap. {{ $episode->episode_number }}</span>
                                            @if($episode->duration_minutes)<span>· {{ $episode->duration_minutes }} min</span>@endif
                                            @if($episode->air_date)<span>· {{ $episode->air_date->format('d/m/Y') }}</span>@endif
                                        </span>
                                        @if($episode->overview)<span class="series-episode__excerpt">{{ Str::limit($episode->overview, 120) }}</span>@endif
                                    </span>
                                    <span class="series-episode__chevron-wrap" aria-hidden="true">
                                        <x-heroicon-o-chevron-down class="series-episode__chevron size-4" />
                                    </span>
                                </button>
                                <div class="series-episode__panel" id="episode-panel-{{ $episode->id }}" role="region" aria-labelledby="episode-trigger-{{ $episode->id }}" x-show="expandedEpisode === {{ $episode->id }}" x-cloak>
                                    @if($episode->overview)<p>{{ $episode->overview }}</p>@endif
                                    <div class="series-episode__download-heading"><h4>Enlaces de descarga</h4>@if($episode->air_date)<span>Estreno: {{ $episode->air_date->format('d/m/Y') }}</span>@endif</div>
                                    <div class="series-downloads">
                                        @forelse($episode->torrents as $torrent)
                                            <a class="series-download" href="{{ route('downloads.series', ['series' => $series, 'capitulo' => $episode->id]) }}#enlace-{{ $torrent->id }}"><x-heroicon-o-arrow-down-tray class="size-4" /> {{ $torrent->quality }} @if($torrent->file_size)<span>· {{ $torrent->file_size }}</span>@endif<span>Ver enlaces</span></a>
                                        @empty
                                            <p class="series-empty-inline">@if($seasonPacks->isNotEmpty())Este capítulo está disponible en el pack de temporada completa.@else Los enlaces de este capítulo todavía no están disponibles.@endif</p>
                                        @endforelse
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="series-empty"><x-heroicon-o-film class="size-8" /><h3>Esta temporada está por llegar</h3><p>Aún no hay capítulos registrados. Consulta otra temporada.</p></div>
                        @endforelse
                    </div>
                </div>
            @empty
                <div class="series-empty"><x-heroicon-o-rectangle-stack class="size-8" /><h3>Próximamente</h3><p>Las temporadas de esta serie todavía no están disponibles.</p></div>
            @endforelse
            @if(! empty($series->editorial_content))
                <div class="movie-overview media-editorial-section">
                    <div class="section-heading"><h2>Análisis y detalles</h2></div>
                    <div class="media-editorial-content">{!! \App\Support\HtmlSanitizer::cleanEditorial($series->editorial_content) !!}</div>
                </div>
            @endif
        </section>
        <aside class="series-about" aria-labelledby="about-heading" x-data="{ aboutOpen: true, castOpen: false, showAllCast: false }">
            <div class="series-about__card" :class="{ 'is-open': aboutOpen }">
                <button type="button" class="series-about__accordion-btn" @click="aboutOpen = !aboutOpen" :aria-expanded="aboutOpen" aria-controls="series-about-panel">
                    <span>Sobre la serie</span>
                    <x-heroicon-o-chevron-down class="size-4 series-about__chevron" />
                </button>
                <div id="series-about-panel" class="series-about__panel">
                    <div class="series-about__panel-inner">
                        <div class="series-about__grid">
                            <h2 id="about-heading">Sobre la serie</h2>
                            <div class="series-about__top">
                                <div class="series-about__poster"><img src="{{ $series->poster_url }}" alt="Póster de {{ $series->title }}" loading="lazy"></div>
                                <dl class="series-about__details">
                                    @if($series->original_title)<div><dt>Título original</dt><dd>{{ $series->original_title }}</dd></div>@endif
                                    @if($series->creators->isNotEmpty())<div><dt>Creación</dt><dd>{{ $series->creators->pluck('name')->join(', ') }}</dd></div>@endif
                                </dl>
                            </div>
                            <dl class="series-about__stats">
                                <div><dt>Temporadas</dt><dd>{{ $series->number_of_seasons }}</dd></div>
                                @if($series->number_of_episodes)<div><dt>Capítulos</dt><dd>{{ $series->number_of_episodes }}</dd></div>@endif
                            </dl>
                            @if($series->genres->isNotEmpty())<div class="series-genres">@foreach($series->genres as $genre)<a href="{{ route('series.index', ['genre' => $genre->slug]) }}">{{ $genre->name }}</a>@endforeach</div>@endif
                        </div>
                    </div>
                </div>
            </div>
            @if($series->actors->isNotEmpty())
                <div class="series-about__card" :class="{ 'is-open': castOpen }">
                    <button type="button" class="series-about__accordion-btn" @click="castOpen = !castOpen" :aria-expanded="castOpen" aria-controls="series-cast-panel">
                        <span>Reparto principal <small class="series-about__count">{{ $series->actors->count() }}</small></span>
                        <x-heroicon-o-chevron-down class="size-4 series-about__chevron" />
                    </button>
                    <div id="series-cast-panel" class="series-about__panel">
                        <div class="series-about__panel-inner">
                            <div class="series-about__cast-head">
                                <h2>Reparto principal</h2>
                                <span class="series-about__count">{{ $series->actors->count() }}</span>
                            </div>
                            <div class="series-cast">
                                @foreach($series->actors as $actor)
                                    <div class="series-cast__person" @if($loop->index >= 6) x-show="showAllCast" x-cloak @endif>
                                        @if($actor->profile_path)<img src="{{ asset('storage/'.$actor->profile_path) }}" alt="" loading="lazy">@else<span class="series-cast__initials" aria-hidden="true">{{ Str::upper(Str::substr($actor->name, 0, 1)) }}</span>@endif
                                        <div><strong>{{ $actor->name }}</strong>@if($actor->pivot->character_name)<span>{{ $actor->pivot->character_name }}</span>@endif</div>
                                    </div>
                                @endforeach
                            </div>
                            @if($series->actors->count() > 6)
                                <button type="button" class="series-about__cast-toggle" @click="showAllCast = !showAllCast">
                                    <span x-text="showAllCast ? 'Mostrar menos' : 'Ver todo el reparto (+{{ $series->actors->count() - 6 }})'"></span>
                                    <x-heroicon-o-chevron-down class="size-3.5" ::class="{ 'rotate-180': showAllCast }" />
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            @endif
        </aside>
    </div>
    @if(isset($related) && $related->isNotEmpty())
        <section class="series-shell series-related" aria-labelledby="related-heading">
            <div class="series-section-heading"><h2 id="related-heading">Más series para descubrir</h2><a href="{{ route('series.index') }}">Explorar catálogo <x-heroicon-o-arrow-right class="size-4" /></a></div>
            <div class="poster-grid">
                @foreach($related->take(6) as $item)
                    @include('partials.catalog-card', ['item' => $item, 'type' => 'series'])
                @endforeach
            </div>
        </section>
    @endif
    @include('partials.comments', ['item' => $series, 'type' => 'series'])
</article>
@endsection
