@extends('layouts.app')

@section('title', $franchise->name.' — Colecciones — '.($site['name'] ?? 'PelículasTorrent'))
@section('description', $franchise->overview ?: 'Todas las películas de '.$franchise->name.' en orden cronológico.')

@section('content')
<section class="site-shell catalog-page">
    <div style="position:relative;overflow:hidden;border-radius:18px;border:1px solid var(--cinema-line);background:rgba(15,23,42,.75);margin-bottom:28px;">
        @if($franchise->backdrop_path)
            <img src="{{ $franchise->backdrop_url }}"
                 alt=""
                 aria-hidden="true"
                 style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover;opacity:.24;filter:blur(2px);">
        @endif
        <div style="position:relative;z-index:1;display:flex;flex-wrap:wrap;align-items:center;gap:24px;padding:28px;">
            @if($franchise->poster_path || $movies->first()?->poster_url)
                <img src="{{ $franchise->poster_path ? $franchise->poster_url : $movies->first()->poster_url }}"
                     alt="{{ $franchise->name }}"
                     style="width:128px;aspect-ratio:2/3;object-fit:cover;border-radius:12px;border:1px solid rgba(255,255,255,.14);box-shadow:0 16px 32px rgba(0,0,0,.45);">
            @endif
            <div style="flex:1;min-width:240px;">
                <a href="{{ route('collections.index') }}" style="display:inline-flex;align-items:center;gap:6px;font-size:12px;font-weight:650;color:var(--cinema-accent);text-decoration:none;margin-bottom:8px;">
                    ← Todas las colecciones
                </a>
                <h1 style="margin:0 0 8px;font-size:clamp(1.6rem,3vw,2.25rem);">{{ $franchise->name }}</h1>
                <p style="margin:0 0 10px;font-size:13px;font-weight:600;color:var(--cinema-muted);">
                    {{ $movies->count() }} {{ $movies->count() === 1 ? 'película disponible' : 'películas disponibles en orden cronológico' }}
                </p>
                @if($franchise->overview)
                    <p style="margin:0;max-width:740px;color:#cbd5e1;font-size:14px;line-height:1.6;">{{ $franchise->overview }}</p>
                @endif
            </div>
        </div>
    </div>

    <div class="poster-grid configurable-grid" style="--grid-desktop: 6; --grid-tablet: 4; --grid-mobile: 2;">
        @foreach($movies as $index => $sagaMovie)
            <div style="display:flex;flex-direction:column;gap:6px;">
                <span style="font-size:11px;font-weight:700;letter-spacing:.05em;text-transform:uppercase;color:var(--cinema-accent);">
                    Parte {{ $index + 1 }} @if($sagaMovie->release_year)· {{ $sagaMovie->release_year }}@endif
                </span>
                @include('partials.catalog-card', ['item' => $sagaMovie, 'type' => 'movie'])
            </div>
        @endforeach
    </div>
</section>
@endsection
