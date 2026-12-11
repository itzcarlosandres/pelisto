@extends('layouts.app')

@section('hide_header', true)
@section('hide_footer', true)

@section('content')
<div class="welcome-portal" x-data="{
    catalog: 'movies',
    catalogMenuOpen: false,
    page: 0,
    perPage: 6,
    total: {{ $latestItems->count() }},
    scrollProgress: 0,
    atStart: true,
    atEnd: false,
    isDragging: false,
    hasDragged: false,
    startX: 0,
    scrollLeftStart: 0,
    init() {
        this.updatePerPage();
        window.addEventListener('resize', () => {
            this.updatePerPage();
            this.syncScrollState();
        });
        this.$nextTick(() => this.syncScrollState());
    },
    startDrag(e) {
        const el = this.$refs.scroller;
        if (!el || e.button !== 0) return;
        this.isDragging = true;
        this.hasDragged = false;
        this.startX = e.pageX;
        this.scrollLeftStart = el.scrollLeft;
    },
    onDrag(e) {
        if (!this.isDragging) return;
        const el = this.$refs.scroller;
        if (!el) return;
        const dx = e.pageX - this.startX;
        if (Math.abs(dx) > 5) this.hasDragged = true;
        el.scrollLeft = this.scrollLeftStart - dx;
    },
    stopDrag() {
        this.isDragging = false;
        setTimeout(() => { this.hasDragged = false; }, 50);
    },
    onWheel(e) {
        const el = this.$refs.scroller;
        if (!el) return;
        if (Math.abs(e.deltaY) > Math.abs(e.deltaX)) {
            e.preventDefault();
            el.scrollLeft += e.deltaY * 1.3;
        }
    },
    scrubTo(e) {
        const el = this.$refs.scroller;
        const track = e.currentTarget;
        if (!el || !track) return;
        const rect = track.getBoundingClientRect();
        const ratio = Math.min(1, Math.max(0, (e.clientX - rect.left) / rect.width));
        const maxScroll = Math.max(0, el.scrollWidth - el.clientWidth);
        el.scrollTo({ left: ratio * maxScroll, behavior: 'smooth' });
    },
    updatePerPage() {
        const w = window.innerWidth;
        this.perPage = w <= 600 ? 2 : (w <= 1024 ? 4 : 6);
    },
    get pageCount() {
        return Math.max(1, Math.ceil(this.total / this.perPage));
    },
    get rangeLabel() {
        if (this.total === 0) return '00–00 / 00';
        const start = String(this.page * this.perPage + 1).padStart(2, '0');
        const end = String(Math.min(this.total, (this.page + 1) * this.perPage)).padStart(2, '0');
        const tot = String(this.total).padStart(2, '0');
        return `${start}–${end} / ${tot}`;
    },
    syncScrollState() {
        const el = this.$refs.scroller;
        if (!el) return;
        const maxScroll = Math.max(1, el.scrollWidth - el.clientWidth);
        const ratio = Math.min(1, Math.max(0, el.scrollLeft / maxScroll));
        this.scrollProgress = Math.round(ratio * 100);
        this.atStart = el.scrollLeft <= 4;
        this.atEnd = el.scrollLeft >= maxScroll - 4;
        this.page = Math.min(this.pageCount - 1, Math.round(ratio * (this.pageCount - 1)));
    },
    scrollToPage(targetPage) {
        const el = this.$refs.scroller;
        if (!el) return;
        const clamped = Math.max(0, Math.min(this.pageCount - 1, targetPage));
        const maxScroll = Math.max(0, el.scrollWidth - el.clientWidth);
        const targetLeft = this.pageCount <= 1 ? 0 : (clamped / (this.pageCount - 1)) * maxScroll;
        el.scrollTo({ left: targetLeft, behavior: 'smooth' });
    },
    prev() {
        this.scrollToPage(this.page > 0 ? this.page - 1 : this.pageCount - 1);
    },
    next() {
        this.scrollToPage(this.page < this.pageCount - 1 ? this.page + 1 : 0);
    }
}">
    <div class="welcome-portal__glow" aria-hidden="true"></div>

    <div class="site-shell welcome-portal__inner">
        {{-- 1. Marca centrada en una sola línea --}}
        <header class="welcome-portal__brand">
            <a href="{{ route('discover') }}" class="site-brand welcome-portal__logo" aria-label="{{ $site['name'] }} — Entrar al catálogo">
                @include('partials.site-brand')
            </a>
        </header>

        {{-- 2. Buscador central --}}
        @if(!empty($site['welcome_show_search']))
        <section class="welcome-search-wrap" aria-label="Búsqueda rápida en el catálogo">
            <form class="welcome-search"
                  :action="catalog === 'series' ? '{{ route('series.index') }}' : '{{ route('movies.index') }}'"
                  method="GET"
                  role="search">
                <label class="sr-only" for="welcome-search-input">{{ $site['welcome_search_placeholder'] }}</label>
                <input id="welcome-search-input"
                       type="search"
                       name="q"
                       class="welcome-search__input"
                       placeholder="{{ $site['welcome_search_placeholder'] }}"
                       autocomplete="off">

                <div class="welcome-search__divider" aria-hidden="true"></div>

                <div class="welcome-select" @click.outside="catalogMenuOpen = false" @keydown.escape.window="catalogMenuOpen = false">
                    <button type="button"
                            class="welcome-select__trigger"
                            @click="catalogMenuOpen = !catalogMenuOpen"
                            :aria-expanded="catalogMenuOpen"
                            aria-haspopup="listbox"
                            aria-label="Tipo de catálogo">
                        <template x-if="catalog === 'movies'">
                            <x-heroicon-o-film class="size-4 welcome-select__icon" />
                        </template>
                        <template x-if="catalog === 'series'">
                            <x-heroicon-o-tv class="size-4 welcome-select__icon" />
                        </template>
                        <span x-text="catalog === 'series' ? 'Series' : 'Películas'"></span>
                        <x-heroicon-o-chevron-down class="size-3.5 welcome-select__chevron" x-bind:class="{ 'is-open': catalogMenuOpen }" />
                    </button>

                    <div class="welcome-select__menu"
                         x-show="catalogMenuOpen"
                         x-cloak
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                         x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
                         role="listbox">
                        <button type="button"
                                class="welcome-select__option"
                                :class="{ 'is-selected': catalog === 'movies' }"
                                @click="catalog = 'movies'; catalogMenuOpen = false"
                                role="option"
                                :aria-selected="catalog === 'movies'">
                            <x-heroicon-o-film class="size-4" />
                            <span>Películas</span>
                            <x-heroicon-s-check class="size-3.5 welcome-select__check" x-show="catalog === 'movies'" />
                        </button>
                        <button type="button"
                                class="welcome-select__option"
                                :class="{ 'is-selected': catalog === 'series' }"
                                @click="catalog = 'series'; catalogMenuOpen = false"
                                role="option"
                                :aria-selected="catalog === 'series'">
                            <x-heroicon-o-tv class="size-4" />
                            <span>Series</span>
                            <x-heroicon-s-check class="size-3.5 welcome-select__check" x-show="catalog === 'series'" />
                        </button>
                    </div>
                </div>

                <button type="submit" class="welcome-search__submit">
                    <x-heroicon-o-magnifying-glass class="size-4" />
                    <span>Buscar</span>
                </button>
            </form>
        </section>
        @endif

        {{-- 3. Píldoras de acceso rápido (Idiomas y Calidades) --}}
        @if(!empty($site['welcome_show_filters']) && ($welcomeLanguages->isNotEmpty() || $welcomeQualities->isNotEmpty()))
        <nav class="welcome-pills" aria-label="Accesos rápidos por idioma y calidad">
            @foreach($welcomeLanguages as $lang)
                <a href="{{ route('movies.index', ['language' => $lang->code]) }}" class="welcome-pill">
                    @if(in_array($lang->code, ['lat', 'cas', 'eng'], true))
                        <span aria-hidden="true" @class([
                            'welcome-pill__flag',
                            'poster-card__flag--mx' => $lang->code === 'lat',
                            'poster-card__flag--es' => $lang->code === 'cas',
                            'poster-card__flag--us' => $lang->code === 'eng',
                        ])></span>
                    @elseif($lang->flag)
                        <span class="welcome-pill__flag-emoji" aria-hidden="true">{{ $lang->flag }}</span>
                    @else
                        <x-heroicon-o-language class="size-3.5 welcome-pill__icon" aria-hidden="true" />
                    @endif
                    <span>{{ $lang->name }}</span>
                </a>
            @endforeach
            @foreach($welcomeQualities as $quality)
                @php
                    $qLower = strtolower($quality->name);
                    $qIcon = match(true) {
                        str_contains($qLower, '4k') || str_contains($qLower, '2160') => 'sparkles',
                        str_contains($qLower, 'web') => 'cloud-arrow-down',
                        str_contains($qLower, '1080') => 'tv',
                        default => 'film',
                    };
                @endphp
                <a href="{{ route('movies.index', ['quality' => $quality->name]) }}" @class(['welcome-pill', 'welcome-pill--quality', 'welcome-pill--4k' => str_contains($qLower, '4k') || str_contains($qLower, '2160')])>
                    <x-dynamic-component :component="'heroicon-o-'.$qIcon" class="size-3.5" aria-hidden="true" />
                    <span>{{ $quality->name }}</span>
                </a>
            @endforeach
        </nav>
        @endif

        {{-- 4. Carrusel Últimas incorporaciones con scroll suave nativo --}}
        @if(!empty($site['welcome_show_latest']) && $latestItems->isNotEmpty())
        <section class="welcome-latest" aria-labelledby="welcome-latest-heading">
            <div class="welcome-latest__header">
                <h1 id="welcome-latest-heading" class="welcome-latest__title">
                    {{ $site['welcome_latest_title'] ?? 'Últimas incorporaciones' }}
                </h1>
                <div class="welcome-latest__controls">
                    <span class="welcome-latest__counter" x-text="rangeLabel"></span>
                    <button type="button" class="welcome-latest__nav" @click="prev()" aria-label="Anteriores">
                        <x-heroicon-o-arrow-left class="size-4" />
                    </button>
                    <button type="button" class="welcome-latest__nav" @click="next()" aria-label="Siguientes">
                        <x-heroicon-o-arrow-right class="size-4" />
                    </button>
                </div>
            </div>

            <div class="welcome-latest__viewport" :class="{ 'has-left-fade': !atStart, 'has-right-fade': !atEnd }">
                <div class="welcome-latest__scroller"
                     :class="{ 'is-dragging': isDragging }"
                     x-ref="scroller"
                     @scroll.passive="syncScrollState()"
                     @mousedown="startDrag($event)"
                     @mousemove.window="onDrag($event)"
                     @mouseup.window="stopDrag()"
                     @wheel="onWheel($event)">
                    @foreach($latestItems as $entry)
                    <a href="{{ $entry['url'] }}" class="welcome-card" draggable="false" @click="if (hasDragged) $event.preventDefault()">
                        <div class="welcome-card__poster">
                            @if($entry['poster'])
                                <img src="{{ $entry['poster'] }}" alt="" width="240" height="360" loading="lazy" decoding="async">
                            @else
                                <div class="welcome-card__fallback" aria-hidden="true">
                                    <x-heroicon-o-film class="size-7" />
                                </div>
                            @endif
                            <div class="welcome-card__shade" aria-hidden="true"></div>
                            <div class="welcome-card__badges">
                                <span class="welcome-card__type">{{ $entry['type'] }}</span>
                                @if($entry['year'])
                                    <span class="welcome-card__year">{{ $entry['year'] }}</span>
                                @endif
                            </div>
                            <span class="welcome-card__play" aria-hidden="true">
                                <x-heroicon-s-play class="size-5" />
                            </span>
                        </div>
                        <span class="welcome-card__name">{{ $entry['title'] }}</span>
                    </a>
                    @endforeach
                </div>
            </div>

            <div class="welcome-latest__footer">
                <div class="welcome-latest__progress" @click="scrubTo($event)" title="Haz clic para desplazarte">
                    <span class="welcome-latest__progress-bar" :style="{ width: Math.max(12, scrollProgress || (100 / pageCount)) + '%' }"></span>
                </div>
                <div class="welcome-latest__dots" role="tablist" aria-label="Páginas del carrusel">
                    <template x-for="n in pageCount" :key="n">
                        <button type="button"
                                class="welcome-latest__dot"
                                :class="{ 'is-active': page === (n - 1) }"
                                @click="scrollToPage(n - 1)"
                                :aria-label="'Ir a página ' + n"></button>
                    </template>
                </div>
            </div>
        </section>
        @endif

        {{-- 5. Botón principal de entrada al catálogo completo --}}
        <div class="welcome-cta">
            <a href="{{ route('discover') }}" class="welcome-cta__btn">
                <span>{{ $site['welcome_cta_label'] ?? 'Explorar catálogo' }}</span>
                <x-heroicon-o-arrow-right class="size-4" />
            </a>
        </div>
    </div>
</div>
@endsection
