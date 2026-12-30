@extends('layouts.app')

@section('title', $movie->title.' - PelículasTorrent')

@section('description', \Illuminate\Support\Str::limit($movie->synopsis, 160))




@section('content')
<article class="series-detail" x-data="movieActions">
    <section class="series-hero" aria-labelledby="movie-title">
        <img @class(['series-hero__image', 'series-hero__image--fallback' => !$movie->backdrop_path && $movie->poster_path]) src="{{ $movie->backdrop_url }}" alt="" fetchpriority="high" onerror="this.src='{{ $movie->poster_url }}'; this.classList.add('series-hero__image--fallback');"><div class="series-hero__shade"></div>
        <div class="series-shell series-hero__inner">
            <nav class="series-breadcrumb" aria-label="Ruta de navegación"><a href="{{ route('home') }}">Inicio</a><span aria-hidden="true">/</span><a href="{{ route('movies.index') }}">Películas</a><span aria-hidden="true">/</span><span>{{ $movie->title }}</span></nav>
            <div class="movie-hero__layout">
                <div class="series-hero__copy"><h1 id="movie-title">{{ $movie->title }}</h1>
                    <div class="series-facts">@if($movie->imdb_rating || $movie->rating_tmdb)<span class="series-rating"><x-heroicon-s-star class="size-4" /> {{ $movie->imdb_rating ?: $movie->rating_tmdb }} <small>{{ $movie->imdb_rating ? 'IMDb' : 'TMDB' }}</small></span>@endif<span>{{ $movie->release_year }}</span>@if($movie->duration_minutes)<span>{{ $movie->duration_minutes }} min</span>@endif<span>Película</span></div>
                    @if($movie->synopsis)<p class="series-hero__synopsis">{{ Str::limit($movie->synopsis, 260) }}</p>@endif
                    @include('partials.detail-torrent-metadata', ['media' => $movie])
                    <x-detail-rating :item="$movie" type="movie" :user-rating="$userRating" />
                    <div class="series-hero__actions">
                        @if($movie->activeVideos->isNotEmpty())
                            <a class="series-button series-button--primary" href="#reproductor">
                                <x-heroicon-s-play class="size-5" /> Ver Online
                            </a>
                            <a class="series-button series-button--secondary" href="{{ route('downloads.movie', $movie) }}">
                                <x-heroicon-o-arrow-down-tray class="size-5" /> Descargar
                            </a>
                        @else
                            <a class="series-button series-button--primary" href="{{ route('downloads.movie', $movie) }}">
                                <x-heroicon-o-arrow-down-tray class="size-5" /> Ver descargas
                            </a>
                        @endif
                        @if($movie->trailer_youtube_id)
                            <a class="series-button series-button--secondary" href="https://www.youtube.com/watch?v={{ $movie->trailer_youtube_id }}" target="_blank" rel="noopener noreferrer">
                                <x-heroicon-o-play class="size-5" /> Ver tráiler
                                <span class="sr-only"> (abre en otra pestaña)</span>
                            </a>
                        @endif
                        @include('partials.save-button', ['item' => $movie, 'type' => 'movie', 'compact' => false])
                        <button class="series-button series-button--secondary" type="button" @click="shareMovie()">
                            <x-heroicon-o-share class="size-4" /> Compartir
                        </button>
                    </div>
                </div>

                <aside class="movie-hero__about" aria-labelledby="movie-about">
                    <div class="movie-hero__poster"><img src="{{ $movie->poster_url }}" alt="Póster de {{ $movie->title }}" loading="lazy"></div>
                    <h2 id="movie-about">Sobre la película</h2>
                    <dl class="movie-hero__details">
                        @if($movie->original_title)<div><dt>Título original</dt><dd>{{ $movie->original_title }}</dd></div>@endif
                        @if($movie->directors->isNotEmpty())<div><dt>Dirección</dt><dd>{{ $movie->directors->pluck('name')->join(', ') }}</dd></div>@endif
                        @if($movie->imdb_id)<div><dt>Referencia</dt><dd><a class="movie-reference-link" href="https://www.imdb.com/title/{{ $movie->imdb_id }}/" target="_blank" rel="noopener noreferrer"><x-heroicon-o-arrow-top-right-on-square class="size-4" /><span>Ver en IMDb</span><span class="sr-only">(abre en otra pestaña)</span></a></dd></div>@endif
                    </dl>
                    @if($movie->genres->isNotEmpty())<div class="movie-hero__genres">@foreach($movie->genres as $genre)<a href="{{ route('movies.index', ['genre' => $genre->slug]) }}">{{ $genre->name }}</a>@endforeach</div>@endif
                </aside>
            </div>
        </div>
    </section>
    <div @class(['series-shell', 'series-body', 'series-body--with-sidebar' => $movie->actors->isNotEmpty()])>
        <div class="movie-main">
            <section class="movie-overview">
                <div class="section-heading"><h2>La historia</h2></div>
                <p>{{ $movie->synopsis ?: 'La sinopsis de esta película todavía no está disponible.' }}</p>
                @if(! empty($movie->editorial_content))
                    <div class="media-editorial-content">{!! \App\Support\HtmlSanitizer::cleanEditorial($movie->editorial_content) !!}</div>
                @endif
            </section>
            @include('partials.telegram-cta')

            @if($movie->activeVideos->isNotEmpty())
                @can('online_videos')
                <section id="reproductor" class="movie-player-section" 
                         @keydown.escape.window="if (theaterMode) toggleTheater()"
                         x-data="{
                    activeServer: 0,
                    theaterMode: false,
                    servers: {{ Js::from($movie->activeVideos->map(fn ($v) => [
                        'id' => $v->id,
                        'name' => $v->server_name,
                        'title' => $v->title ?: $v->server_name,
                        'url' => $v->embed_url,
                        'language' => $v->language,
                        'quality' => $v->quality,
                    ])) }},
                    currentUrl() {
                        return this.servers[this.activeServer]?.url || '';
                    },
                    toggleTheater() {
                        this.theaterMode = !this.theaterMode;
                        if (this.theaterMode) {
                            document.body.classList.add('theater-mode-active');
                        } else {
                            document.body.classList.remove('theater-mode-active');
                        }
                    }
                }">
                    <!-- Fondo oscurecido para modo cine con clic para cerrar -->
                    <div x-show="theaterMode" 
                         x-cloak 
                         class="movie-player-backdrop" 
                         @click="toggleTheater()">
                    </div>

                    <div class="movie-player-header">
                        <div class="movie-player-header__lead">
                            <span class="movie-player-badge">
                                <span class="movie-player-badge__dot"></span>
                                Streaming
                            </span>
                            <h2 class="movie-player-title">Ver Online</h2>
                        </div>
                        <div class="movie-player-actions">
                            <button type="button" class="movie-player-btn" @click="toggleTheater()" :class="{ 'movie-player-btn--active': theaterMode }">
                                <x-heroicon-o-tv class="size-4" />
                                <span x-text="theaterMode ? 'Salir de modo cine' : 'Modo cine'"></span>
                            </button>
                        </div>
                    </div>

                    <div class="movie-player-tabs" role="tablist">
                        <template x-for="(srv, idx) in servers" :key="srv.id">
                            <button type="button" 
                                    class="movie-player-tab" 
                                    :class="{ 'movie-player-tab--active': activeServer === idx }"
                                    @click="activeServer = idx">
                                <span class="movie-player-tab__name" x-text="srv.title"></span>
                                <span class="movie-player-tab__lang" x-text="srv.language"></span>
                                <span class="movie-player-tab__quality" x-text="srv.quality"></span>
                            </button>
                        </template>
                    </div>

                    <div class="movie-player-screen-wrap" :class="{ 'movie-player-screen-wrap--theater': theaterMode }">
                        <!-- Botón flotante para cerrar modo cine -->
                        <button type="button" 
                                x-show="theaterMode" 
                                x-cloak
                                class="movie-player-theater-close" 
                                @click="toggleTheater()" 
                                aria-label="Cerrar modo cine" 
                                title="Cerrar modo cine (Escape)">
                            <x-heroicon-o-x-mark class="size-4" />
                            <span>Cerrar modo cine (Esc)</span>
                        </button>

                        <div class="movie-player-screen">
                            <iframe :src="currentUrl()" 
                                    class="movie-player-iframe" 
                                    frameborder="0" 
                                    allowfullscreen 
                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                    sandbox="allow-scripts allow-same-origin allow-forms allow-presentation allow-fullscreen">
                            </iframe>
                        </div>
                        <div class="movie-player-screen-footer">
                            <p class="movie-player-notice">
                                <x-heroicon-o-information-circle class="size-4 shrink-0 text-cyan-400" />
                                <span>Reproduciendo en <strong x-text="servers[activeServer]?.title"></strong>. Si el servidor tarda en conectar o se detiene, prueba cambiando de opción en la barra superior.</span>
                            </p>
                        </div>
                    </div>
                </section>
                @else
                <section id="reproductor" class="movie-player-section">
                    @include('partials.membership-locked', ['title' => 'Reproducción online para miembros', 'description' => 'El reproductor online con los servidores embebidos está disponible para miembros. La ficha, la sinopsis y los metadatos de descarga siguen abiertos para todos.'])
                </section>
                @endcan
            @endif

            @php
                $torrents = $movie->torrents->filter(fn ($t) => $t->isPubliclyAvailable())->values();
                $directLinks = $movie->activeDownloadLinks ?? collect();
                $totalVersions = $torrents->count() + $directLinks->count();
            @endphp
            <section id="torrents" class="movie-download-section">
                <div class="movie-download-header">
                    <div class="movie-download-header__copy">
                        <span class="movie-download-eyebrow">Enlaces y calidades</span>
                        <h2>Descargas disponibles</h2>
                        <p>Elige la versión optimizada para tu dispositivo o reproductor.</p>
                    </div>
                    @if($totalVersions > 0)
                        <div class="movie-download-header__badge">
                            <span class="movie-download-badge">
                                <x-heroicon-s-sparkles class="size-3.5" />
                                {{ $totalVersions }} {{ $totalVersions === 1 ? 'versión' : 'versiones' }}
                            </span>
                        </div>
                    @endif
                </div>

                @if($totalVersions > 0)
                    <div class="movie-releases-list">
                        @foreach($torrents as $torrent)
                            <div class="movie-release-card" id="enlace-{{ $torrent->id }}">
                                <div class="movie-release-card__main">
                                    <div class="movie-release-card__title-row">
                                        <span class="movie-release-card__quality">{{ $torrent->quality }}</span>
                                        @if(($site['downloads_show_verified'] ?? true) && $torrent->is_verified)
                                            <span class="movie-release-card__verified" title="Archivo verificado">
                                                <x-heroicon-s-check-badge class="size-3.5" /> Verificado
                                            </span>
                                        @endif
                                        @if(($site['downloads_show_size'] ?? true) && $torrent->file_size)
                                            <span class="movie-release-card__size">
                                                <x-heroicon-o-circle-stack class="size-3.5" />
                                                {{ $torrent->file_size }}
                                            </span>
                                        @endif
                                    </div>

                                    <div class="movie-release-card__meta-row">
                                        @if(($site['downloads_show_codec'] ?? true) && $torrent->codec)
                                            <span class="movie-release-tag" title="Códec de vídeo">
                                                <x-heroicon-o-video-camera class="size-3" />
                                                {{ $torrent->codec }}
                                            </span>
                                        @endif

                                        @if(($site['downloads_show_languages'] ?? true) && !empty($torrent->audio_languages))
                                            <span class="movie-release-tag" title="Idiomas de audio">
                                                <x-heroicon-o-speaker-wave class="size-3" />
                                                {{ implode(', ', $torrent->audio_languages) }}
                                            </span>
                                        @endif

                                        @if(($site['downloads_show_subtitles'] ?? true) && !empty($torrent->subtitles))
                                            <span class="movie-release-tag" title="Subtítulos">
                                                <x-heroicon-o-chat-bubble-left-ellipsis class="size-3" />
                                                Subs: {{ implode(', ', $torrent->subtitles) }}
                                            </span>
                                        @endif

                                        @if(($site['downloads_show_seeders'] ?? true) && $torrent->seeders_count !== null)
                                            <span class="movie-release-tag movie-release-tag--health" title="Disponibilidad P2P">
                                                <span class="movie-health-dot"></span>
                                                {{ number_format($torrent->seeders_count) }} seeds
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                <div class="movie-release-card__actions">
                                    <a class="movie-btn movie-btn--primary" href="{{ route('downloads.movie', $movie) }}#enlace-{{ $torrent->id }}">
                                        <span>Ver enlaces</span>
                                        <x-heroicon-o-arrow-right class="size-4" />
                                    </a>
                                </div>
                            </div>
                        @endforeach

                        @foreach($directLinks as $link)
                            <div class="movie-release-card" id="direct-{{ $link->id }}">
                                <div class="movie-release-card__main">
                                    <div class="movie-release-card__title-row">
                                        <span class="movie-release-card__quality">{{ $link->quality ?: 'HD' }}</span>
                                        <span class="movie-release-card__verified" title="Descarga directa">
                                            <x-heroicon-o-cloud-arrow-down class="size-3.5" /> {{ $link->server }}
                                        </span>
                                        @if(($site['downloads_show_size'] ?? true) && $link->file_size)
                                            <span class="movie-release-card__size">
                                                <x-heroicon-o-circle-stack class="size-3.5" />
                                                {{ $link->file_size }}
                                            </span>
                                        @endif
                                    </div>

                                    <div class="movie-release-card__meta-row">
                                        @if(($site['downloads_show_languages'] ?? true) && !empty($link->audio_languages))
                                            <span class="movie-release-tag" title="Idiomas de audio">
                                                <x-heroicon-o-speaker-wave class="size-3" />
                                                {{ strtoupper(implode(', ', $link->audio_languages)) }}
                                            </span>
                                        @endif
                                        @if($link->parts_count > 1)
                                            <span class="movie-release-tag">
                                                {{ $link->parts_count }} partes
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                <div class="movie-release-card__actions">
                                    <a class="movie-btn movie-btn--primary" href="{{ route('downloads.movie', $movie) }}#direct-{{ $link->id }}">
                                        <span>Ver enlaces</span>
                                        <x-heroicon-o-arrow-right class="size-4" />
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="movie-download-empty">
                        <x-heroicon-o-arrow-down-tray class="size-8" />
                        <h3>Enlaces próximamente</h3>
                        <p>Aún no hay descargas disponibles para esta película. Estamos preparando los enlaces en la mejor calidad.</p>
                        @auth
                            <a href="{{ route('account.requests') }}" class="movie-btn movie-btn--secondary mt-2">Pedir esta película</a>
                        @endauth
                    </div>
                @endif
            </section>

            @if($movie->franchise && $movie->franchise->movies->count() > 1)
                <section class="movie-saga-section">
                    <div class="movie-saga-header" style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
                        <div>
                            <span class="movie-saga-badge">Colección</span>
                            <h2 class="movie-saga-title">{{ $movie->franchise->name }}</h2>
                        </div>
                        <a href="{{ route('collections.show', $movie->franchise->slug) }}" style="font-size:13px;font-weight:650;color:var(--cinema-accent);text-decoration:none;">
                            Ver saga completa →
                        </a>
                    </div>
                    <div class="movie-saga-grid">
                        @foreach($movie->franchise->movies as $sagaMovie)
                            <a href="{{ route('movie.show', $sagaMovie) }}" 
                               @class(['movie-saga-card', 'movie-saga-card--current' => $sagaMovie->id === $movie->id])>
                                <img src="{{ $sagaMovie->poster_url }}" alt="{{ $sagaMovie->title }}" class="movie-saga-card__poster" loading="lazy">
                                <div class="movie-saga-card__info">
                                    <span class="movie-saga-card__title">{{ $sagaMovie->title }}</span>
                                    <span class="movie-saga-card__year">{{ $sagaMovie->release_year }}</span>
                                </div>
                                @if($sagaMovie->id === $movie->id)
                                    <span class="movie-saga-card__pill">Viendo</span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
        @if($movie->actors->isNotEmpty())
            <aside class="series-about movie-cast-sidebar" aria-labelledby="movie-cast" x-data="{ expanded: false }">
                <h2 id="movie-cast">Reparto principal</h2>
                <div class="series-cast" id="movie-cast-list">
                    @foreach($movie->actors->take(5) as $actor)
                        <div class="series-cast__person">
                            @if($actor->profile_path)<img src="{{ asset('storage/'.$actor->profile_path) }}" alt="" loading="lazy">@else<span class="series-cast__initials" aria-hidden="true">{{ Str::upper(Str::substr($actor->name, 0, 1)) }}</span>@endif
                            <div><strong>{{ $actor->name }}</strong>@if($actor->pivot->character_name)<span>{{ $actor->pivot->character_name }}</span>@endif</div>
                        </div>
                    @endforeach
                    @if($movie->actors->count() > 5)
                        <div class="movie-cast-sidebar__fade" aria-hidden="true" x-show="!expanded" x-transition.opacity.duration.200ms></div>
                        <div class="movie-cast-sidebar__more" x-show="expanded" x-cloak x-transition:enter="movie-cast-sidebar__more--transition" x-transition:enter-start="movie-cast-sidebar__more--collapsed" x-transition:enter-end="movie-cast-sidebar__more--expanded" x-transition:leave="movie-cast-sidebar__more--transition" x-transition:leave-start="movie-cast-sidebar__more--expanded" x-transition:leave-end="movie-cast-sidebar__more--collapsed">
                            @foreach($movie->actors->skip(5) as $actor)
                                <div class="series-cast__person">
                                    @if($actor->profile_path)<img src="{{ asset('storage/'.$actor->profile_path) }}" alt="" loading="lazy">@else<span class="series-cast__initials" aria-hidden="true">{{ Str::upper(Str::substr($actor->name, 0, 1)) }}</span>@endif
                                    <div><strong>{{ $actor->name }}</strong>@if($actor->pivot->character_name)<span>{{ $actor->pivot->character_name }}</span>@endif</div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
                @if($movie->actors->count() > 5)
                    <button class="movie-cast-sidebar__toggle" type="button" @click="expanded = !expanded" :aria-expanded="expanded.toString()" x-bind:class="{ 'is-expanded': expanded }" aria-controls="movie-cast-list">
                        <span x-text="expanded ? 'Ver menos' : 'Ver reparto completo'"></span>
                        <span class="movie-cast-sidebar__chevron" x-bind:class="{ 'is-rotated': expanded }"><x-heroicon-o-chevron-down class="size-4" /></span>
                    </button>
                @endif
            </aside>
        @endif
    </div>
    @if($related->isNotEmpty())<section class="site-shell catalog-section"><div class="section-heading"><h2>Más películas para descubrir</h2><a href="{{ route('movies.index') }}">Ver catálogo <x-heroicon-o-arrow-right class="size-4" /></a></div><div class="poster-grid">@foreach($related as $item) @include('partials.catalog-card', ['item' => $item, 'type' => 'movie']) @endforeach</div></section>@endif
    <div class="site-toast" role="status" x-show="message" x-cloak x-text="message"></div>
    @include('partials.comments', ['item' => $movie, 'type' => 'movie'])
</article>
@endsection
