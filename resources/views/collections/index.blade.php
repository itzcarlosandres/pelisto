@extends('layouts.app')

@section('title', 'Colecciones y Sagas — '.($site['name'] ?? 'PelículasTorrent'))
@section('description', 'Explora todas las sagas y colecciones completas de películas ordenadas cronológicamente.')

@section('content')
<section class="site-shell catalog-page">
    <header class="catalog-page__heading" style="display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:16px;">
        <div>
            <h1>Colecciones y Sagas</h1>
            <p>Franquicias completas agrupadas automáticamente para verlas en orden cronológico.</p>
        </div>
        <form action="{{ route('collections.index') }}" method="GET" style="display:flex;gap:8px;align-items:center;">
            <input type="search"
                   name="q"
                   value="{{ $q }}"
                   placeholder="Buscar saga..."
                   aria-label="Buscar colección"
                   style="min-width:220px;padding:9px 12px;border-radius:10px;border:1px solid var(--cinema-line);background:rgba(15,23,42,.65);color:var(--cinema-text);font-size:13px;">
            <button type="submit" class="button-primary" style="padding:9px 14px;font-size:13px;">Buscar</button>
        </form>
    </header>

    @if($collections->isNotEmpty())
        <div class="poster-grid configurable-grid" style="--grid-desktop: 5; --grid-tablet: 3; --grid-mobile: 2;">
            @foreach($collections as $collection)
                @php
                    $poster = $collection->poster_path
                        ? $collection->poster_url
                        : ($collection->movies->first()?->poster_url ?? asset('images/no-poster.svg'));
                @endphp
                <a href="{{ route('collections.show', $collection->slug) }}" class="poster-card" style="text-decoration:none;">
                    <div class="poster-card__media">
                        <img src="{{ $poster }}" alt="{{ $collection->name }}" loading="lazy">
                        <div class="poster-card__badges">
                            <span class="poster-card__pill">{{ $collection->movies_count }} {{ $collection->movies_count === 1 ? 'película' : 'películas' }}</span>
                        </div>
                    </div>
                    <div class="poster-card__body">
                        <h2 class="poster-card__title">{{ $collection->name }}</h2>
                        @if($collection->overview)
                            <p class="poster-card__meta" style="display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">{{ $collection->overview }}</p>
                        @endif
                    </div>
                </a>
            @endforeach
        </div>

        <div class="catalog-pagination">
            {{ $collections->links() }}
        </div>
    @else
        <div class="empty-catalog-state">
            <p>{{ $q !== '' ? 'No encontramos colecciones que coincidan con tu búsqueda.' : 'Aún no hay colecciones disponibles.' }}</p>
        </div>
    @endif
</section>
@endsection
