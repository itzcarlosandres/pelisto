@php
    $isSeries = $type === 'series';
    $routeName = $isSeries ? 'series.index' : 'movies.index';
    $sortOptions = ['date' => 'Más recientes', 'modified' => 'Actualizadas recientemente', 'imdb' => 'Mejor valoradas en IMDb', 'tmdb' => 'Mejor valoradas en TMDB', 'views_historic' => 'Más populares', 'title' => 'Título: A–Z'];
    $filterNames = ['year', 'quality', 'language'];
    $currentSort = match (request('sort', $sort ?? 'date')) {
        'rating' => 'tmdb',
        'downloads', 'views_today' => 'views_historic',
        default => request('sort', 'date'),
    };
@endphp
<section class="site-shell catalog-page">
    <div class="catalog-page__heading">
        <div><h1>{{ $isSeries ? 'Series' : 'Películas' }}</h1><p>{{ $isSeries ? 'Encuentra una historia a la que volver.' : 'Elige tu próxima película.' }}</p></div>
        <div class="catalog-page__meta">
            <span>{{ number_format($items->total()) }} {{ $isSeries ? ($items->total() === 1 ? 'serie' : 'series') : ($items->total() === 1 ? 'película' : 'películas') }}</span>
            @if(!empty($site['telegram_channel_url']))
                <a class="catalog-telegram-btn" href="{{ $site['telegram_channel_url'] }}" target="_blank" rel="noopener noreferrer">
                    <svg viewBox="0 0 24 24" fill="currentColor" class="size-4" aria-hidden="true"><path d="M11.944 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0a12 12 0 0 0-.056 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 0 1 .171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.9-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.48.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.216.325-.437.893-.663 3.498-1.524 5.83-2.529 6.998-3.014 3.332-1.386 4.025-1.627 4.476-1.635z"/></svg>
                    <span>Unirse al grupo</span>
                </a>
            @endif
        </div>
    </div>
    <form method="GET" action="{{ route($routeName) }}" class="catalog-tools">
        @if(request('genre'))<input type="hidden" name="genre" value="{{ request('genre') }}">@endif
        <div class="catalog-toolbar">
            <div class="catalog-search" x-data="{ term: @js(request('q', '')) }"><x-heroicon-o-magnifying-glass class="size-5" /><label class="sr-only" for="catalog-search">Buscar por título</label><input id="catalog-search" name="q" type="search" x-model="term" placeholder="{{ $isSeries ? 'Buscar una serie…' : 'Buscar una película…' }}"><button type="button" class="icon-button" x-show="term.length" x-cloak @click="term = ''; $nextTick(() => document.getElementById('catalog-search').focus())" aria-label="Limpiar búsqueda"><x-heroicon-o-x-mark class="size-4" /></button></div>
            <label class="catalog-sort"><span class="sr-only">Ordenar resultados</span><select name="sort">@foreach($sortOptions as $value => $label)<option value="{{ $value }}" @selected($currentSort === $value)>{{ $label }}</option>@endforeach</select></label>
            <button class="series-button series-button--primary" type="submit">Buscar</button>
        </div>
        <details class="catalog-filters" @if(collect($filterNames)->contains(fn ($key) => request()->filled($key))) open @endif>
            <summary><x-heroicon-o-adjustments-horizontal class="size-4" /> Filtros <x-heroicon-o-chevron-down class="size-4" /></summary>
            <div class="catalog-filters__fields">
                <label>Año<select name="year"><option value="">Todos los años</option>@foreach($years as $year)<option value="{{ $year }}" @selected((string) request('year') === (string) $year)>{{ $year }}</option>@endforeach</select></label>
                <label>Calidad<select name="quality"><option value="">Todas las calidades</option>@foreach($qualities as $quality)<option value="{{ $quality->name }}" @selected(request('quality') === $quality->name)>{{ $quality->name }}</option>@endforeach</select></label>
                <label>Audio<select name="language"><option value="">Todos los idiomas</option>@foreach($catalogLanguages as $language)<option value="{{ $language->code }}" @selected(request('language') === $language->code)>{{ $language->flag }} {{ $language->name }}</option>@endforeach</select></label>
                <button type="submit" class="series-button series-button--secondary">Aplicar filtros</button><a class="text-link" href="{{ route($routeName) }}">Restablecer</a>
            </div>
        </details>
    </form>
    <nav class="catalog-genres" aria-label="Filtrar por género"><a href="{{ route($routeName, request()->except('genre', 'page')) }}" @if(!request('genre')) aria-current="true" @endif>Todos</a>@foreach($genres as $genre)<a href="{{ route($routeName, array_merge(request()->except('page'), ['genre' => $genre->slug])) }}" @if(request('genre') === $genre->slug) aria-current="true" @endif>{{ $genre->name }}</a>@endforeach</nav>
    @if($items->isNotEmpty())
        <div class="catalog-range">Mostrando {{ $items->firstItem() }}–{{ $items->lastItem() }} de {{ $items->total() }}</div>
        <div class="poster-grid configurable-grid" style="--grid-desktop: {{ (int) $site[$isSeries ? 'series_desktop' : 'movies_desktop'] }}; --grid-tablet: {{ (int) $site[$isSeries ? 'series_tablet' : 'movies_tablet'] }}; --grid-mobile: {{ (int) $site[$isSeries ? 'series_mobile' : 'movies_mobile'] }};">@foreach($items as $item) @include('partials.catalog-card', ['item' => $item, 'type' => $type]) @endforeach</div>
        <div class="catalog-pagination">{{ $items->links() }}</div>
    @else
        <div class="catalog-empty"><x-heroicon-o-magnifying-glass class="size-10" /><h2>No encontramos coincidencias</h2><p>Prueba con otro título o amplía los filtros para explorar más opciones.</p><a class="series-button series-button--primary" href="{{ route($routeName) }}">Ver todo el catálogo</a></div>
    @endif
</section>
