@php
    $entries = match ($kind) {
        'genres' => $navGenres,
        'years' => $navYears,
        default => $navQualities,
    };
    $parameter = match ($kind) {
        'genres' => 'genre',
        'years' => 'year',
        default => 'quality',
    };
@endphp
<div class="navigation-filter">
    @unless($mobile)<h2>Explorar {{ mb_strtolower($label) }}</h2>@endunless
    <div class="navigation-filter__catalogs" role="group" aria-label="Catálogo para {{ mb_strtolower($label) }}">
        <button type="button" @click="catalog = 'movies'" :aria-pressed="catalog === 'movies'">Películas</button>
        <button type="button" @click="catalog = 'series'" :aria-pressed="catalog === 'series'">Series</button>
    </div>
    <div @class(['navigation-filter__list', 'navigation-filter__list--genres' => in_array($kind, ['genres', 'years'], true)])>
        @forelse($entries as $entry)
            @php($value = $kind === 'genres' ? $entry->slug : (string) $entry->name)
            <a href="{{ route($defaultCatalog.'.index', [$parameter => $value]) }}" data-movies="{{ route('movies.index', [$parameter => $value]) }}" data-series="{{ route('series.index', [$parameter => $value]) }}" :href="$el.dataset[catalog]" :aria-current="catalog === @js($defaultCatalog) && @js((string) request($parameter) === $value) ? 'page' : null">{{ $entry->name }}@if($kind === 'qualities' && $entry->resolution)<span>{{ $entry->resolution }}</span>@endif</a>
        @empty
            <p class="navigation-filter__empty">Todavía no hay {{ mb_strtolower($label) }} disponibles.</p>
        @endforelse
    </div>
    <a class="navigation-filter__all" href="{{ route($defaultCatalog.'.index') }}" data-movies="{{ route('movies.index') }}" data-series="{{ route('series.index') }}" :href="$el.dataset[catalog]">Ver catálogo completo<x-heroicon-o-arrow-right class="size-4" /></a>
</div>
