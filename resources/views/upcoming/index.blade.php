@extends('layouts.app')

@section('title', 'Próximos estrenos — '.($site['name'] ?? 'PelículasTorrent'))
@section('description', 'Descubre las próximas películas y series por estrenarse y solicita tus favoritas.')

@section('content')
<section class="site-shell catalog-page">
    <header class="catalog-page__heading">
        <div>
            <h1>Próximos estrenos</h1>
            <p>Lanzamientos anunciados en cine y streaming. Si ya está en nuestro catálogo, verás el aviso «¡Disponible!».</p>
        </div>
    </header>

    @if($items->isNotEmpty())
        <div class="poster-grid configurable-grid" style="--grid-desktop: 7; --grid-tablet: 4; --grid-mobile: 2;">
            @foreach($items as $item)
                @include('partials.upcoming-card', ['item' => $item])
            @endforeach
        </div>
    @else
        <div class="empty-catalog-state">
            <p>No hay próximos estrenos disponibles en este momento. Verifica tu API key de TMDb en Administración.</p>
        </div>
    @endif
</section>
@endsection
