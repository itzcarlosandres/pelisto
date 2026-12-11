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
    <div class="catalog-page__heading"><div><h1>{{ $isSeries ? 'Series' : 'Películas' }}</h1><p>{{ $isSeries ? 'Encuentra una historia a la que volver.' : 'Elige tu próxima película.' }}</p></div><span>{{ number_format($items->total()) }} {{ $isSeries ? ($items->total() === 1 ? 'serie' : 'series') : ($items->total() === 1 ? 'película' : 'películas') }}</span></div>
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
