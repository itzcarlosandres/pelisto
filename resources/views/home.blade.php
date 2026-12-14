@extends('layouts.app')
@section('title', 'PelículasTorrent — Descubre cine y series')
@section('content')
@if($heroSlides->isNotEmpty())
<section class="hero-slider {{ $heroSlides->count() === 1 ? 'hero-slider--single' : '' }}" x-data="heroSlider({{ $heroSlides->count() }}, @js((bool) $site['slider_autoplay']), {{ (int) $site['slider_interval'] }})" aria-label="Películas y series destacadas" aria-roledescription="carrusel" @mouseenter="hovered = true" @mouseleave="hovered = false" @focusin="if (!$event.target.closest('.hero-slider__play')) playing = false" @keydown.arrow-left.prevent="previous()" @keydown.arrow-right.prevent="next()">
    <h1 class="sr-only">Descubre películas y series</h1>
    <div class="hero-slider__viewport" @touchstart.passive="startTouch($event)" @touchend.passive="endTouch($event)">
        <div class="hero-slider__track" :style="{ transform: 'translateX(-' + (start * 100 / columns) + '%)' }" id="featured-slides">
            @foreach($heroSlides as $featured)
            <article class="hero-slide" x-data="{ loaded: false, init() { this.loaded = this.$refs.backdrop.complete } }" :class="{ 'is-loading': !loaded }" role="group" aria-roledescription="diapositiva" aria-label="{{ $loop->iteration }} de {{ $heroSlides->count() }}: {{ $featured->title }}" :inert="!isVisible({{ $loop->index }})" :aria-hidden="!isVisible({{ $loop->index }})">
                <img x-ref="backdrop" class="hero-slide__image" src="{{ $featured->backdrop_url }}" alt="" x-on:load="loaded = true" x-on:error="loaded = true" @if($loop->first) fetchpriority="high" loading="eager" @else loading="lazy" @endif decoding="async">
                <div class="hero-slide__shade" aria-hidden="true"></div>
                <div class="hero-slide__copy">
                    <h2>{{ $featured->title }}</h2>
                    <div class="hero-slide__facts"><span>{{ $featured instanceof \App\Models\Series ? $featured->first_air_year : $featured->release_year }}</span>@if($featured->duration_minutes)<span>{{ $featured->duration_minutes }} min</span>@endif @if($featured->imdb_rating || $featured->rating_tmdb)<span class="hero-slide__rating"><x-heroicon-s-star class="size-4" /><span class="sr-only">Calificación</span> {{ $featured->imdb_rating ?: $featured->rating_tmdb }}</span>@endif</div>
                    <p>{{ Str::limit($featured->synopsis, 190) }}</p>
                    <div class="hero-slide__actions">
                        <a class="hero-cta-btn hero-cta-btn--primary" href="{{ route($featured instanceof \App\Models\Series ? 'series.show' : 'movie.show', $featured->slug) }}">
                            <span class="hero-cta-btn__icon">
                                <x-heroicon-s-play class="size-3.5" />
                            </span>
                            <span class="hero-cta-btn__label">{{ $featured instanceof \App\Models\Series ? 'Explorar serie' : 'Explorar película' }}</span>
                            <x-heroicon-o-arrow-right class="size-4 hero-cta-btn__arrow" />
                            <span class="sr-only">: {{ $featured->title }}</span>
                        </a>
                        @if($featured->trailer_youtube_id)
                        <a class="hero-cta-btn hero-cta-btn--trailer" href="https://www.youtube.com/watch?v={{ $featured->trailer_youtube_id }}" target="_blank" rel="noopener noreferrer">
                            <x-heroicon-o-play class="size-4" />
                            <span>Ver tráiler</span>
                            <span class="sr-only"> de {{ $featured->title }} en YouTube (nueva pestaña)</span>
                        </a>
                        @endif
                    </div>
                </div>
            </article>
            @endforeach
        </div>
    </div>
    @if($heroSlides->count() > 1)
    <div class="hero-slider__controls" x-cloak x-show="pageCount > 1">
        <div class="hero-slider__arrows"><button type="button" @click="previous()" aria-label="Títulos anteriores" aria-controls="featured-slides" title="Anteriores"><x-heroicon-o-chevron-left class="size-4" /></button><button type="button" @click="next()" aria-label="Títulos siguientes" aria-controls="featured-slides" title="Siguientes"><x-heroicon-o-chevron-right class="size-4" /></button></div>
        <div class="hero-slider__pages" role="group" aria-label="Elegir grupo de títulos"><template x-for="number in pageCount" :key="number"><button type="button" @click="goTo(number - 1)" :aria-label="'Mostrar grupo ' + number + ' de ' + pageCount" :aria-current="page === number - 1 ? 'true' : null" aria-controls="featured-slides"><span></span></button></template></div>
        <button class="hero-slider__play" type="button" @click="playing = !playing" :aria-label="playing ? 'Pausar avance automático' : 'Activar avance automático'" :title="playing ? 'Pausar' : 'Reproducir'"><x-heroicon-o-pause class="size-4" x-show="playing" /><x-heroicon-o-play class="size-4" x-show="!playing" /></button>
    </div>
    @endif
    <p class="sr-only" :aria-live="playing ? 'off' : 'polite'" aria-atomic="true" x-text="'Grupo ' + (page + 1) + ' de ' + pageCount"></p>
</section>
@elseif($site['slider_enabled'])
<section class="site-shell home-empty"><h1>Historias que merecen tu tiempo.</h1><p>Explora el catálogo de películas y series.</p><a class="series-button series-button--primary" href="{{ route('movies.index') }}">Explorar catálogo</a></section>
@else
<h1 class="sr-only">Descubre películas y series</h1>
@endif
<div class="site-shell home-content">
    <nav class="quality-nav" aria-label="Explorar por calidad">
        <div class="quality-nav__intro"><span>Explorar por calidad</span><small>Encuentra una versión que se adapte a ti</small></div>
        <div class="quality-nav__list">@foreach($qualities as $quality)<a @class(['quality-nav__item', 'quality-nav__item--featured' => $loop->first]) href="{{ route('movies.index', ['quality' => $quality->name]) }}"><x-heroicon-o-sparkles class="size-3.5" aria-hidden="true" /><strong>{{ $quality->name }}</strong><span class="sr-only">Ver películas en {{ $quality->name }}</span></a>@endforeach</div>
    </nav>
    @if($recommendationSection['items']->isNotEmpty())
    <section class="catalog-section recommendations-section" aria-labelledby="recommendations-heading">
        <div class="section-heading">
            <div>
                <h2 id="recommendations-heading">{{ $recommendationSection['personalized'] ? 'Para ti' : 'Recomendado ahora' }}</h2>
                <p>{{ $recommendationSection['personalized'] ? 'Una selección privada basada en tu lista y las fichas que has visitado.' : 'Una selección para empezar a descubrir historias.' }}</p>
            </div>
            @auth
            <a href="{{ route('account.recommendations') }}">Ver selección <x-heroicon-o-arrow-right class="size-4" /></a>
            @else
            <a href="{{ route('login', ['return' => '/mi-cuenta/recomendaciones']) }}">Personalizar <x-heroicon-o-arrow-right class="size-4" /></a>
            @endauth
        </div>
        <div class="poster-grid configurable-grid" style="--grid-desktop: 7; --grid-tablet: 4; --grid-mobile: 2;">
            @foreach($recommendationSection['items'] as $item)
            @include('partials.catalog-card', ['item' => $item, 'type' => $item instanceof \App\Models\Series ? 'series' : 'movie'])
            @endforeach
        </div>
    </section>
    @endif
    @foreach($homeSections as $section)
    @if($section['type'] === 'discovery')
        @if($discoveryTitles->isNotEmpty())
            @include('partials.home-discovery', ['titles' => $discoveryTitles, 'title' => $section['title']])
        @endif
    @else
    <section class="catalog-section">
        <div class="section-heading"><h2>{{ $section['title'] }}</h2><a href="{{ route($section['media_type'] === 'series' ? 'series.index' : 'movies.index', $section['type'] === 'quality_movies' ? ['quality' => $section['quality']] : []) }}">Ver todas <x-heroicon-o-arrow-right class="size-4" /></a></div>
        <div class="poster-grid configurable-grid" style="--grid-desktop: {{ (int) $section['desktop'] }}; --grid-tablet: {{ (int) $section['tablet'] }}; --grid-mobile: {{ (int) $section['mobile'] }};">@foreach($section['content'] as $item) @include('partials.catalog-card', ['item' => $item, 'type' => $section['media_type']]) @endforeach</div>
    </section>
    @endif
    @endforeach
</div>
@if(!empty($site['telegram_channel_url']))
    <a class="home-telegram-fab" href="{{ $site['telegram_channel_url'] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $site['telegram_button_text'] ?? 'Únete a nuestro Telegram' }}" title="{{ $site['telegram_button_text'] ?? 'Únete a nuestro Telegram' }}">
        <span class="home-telegram-fab__pulse" aria-hidden="true"></span>
        <span class="home-telegram-fab__icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="currentColor" class="size-5"><path d="M11.944 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0a12 12 0 0 0-.056 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 0 1 .171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.9-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.48.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.216.325-.437.893-.663 3.498-1.524 5.83-2.529 6.998-3.014 3.332-1.386 4.025-1.627 4.476-1.635z"/></svg>
        </span>
        <span class="home-telegram-fab__label">{{ $site['telegram_button_text'] ?? 'Únete a Telegram' }}</span>
    </a>
@endif
@endsection
