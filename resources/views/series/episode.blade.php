@extends('layouts.app')

@section('content')
    <article class="series-detail">
        <div class="series-shell series-body series-body--with-sidebar">
            <section class="series-episodes" aria-labelledby="episode-title">
                <nav class="series-breadcrumb" aria-label="Ruta de navegación">
                    <a href="{{ route('home') }}">Inicio</a><span aria-hidden="true">/</span><a href="{{ route('series.index') }}">Series</a><span aria-hidden="true">/</span><a href="{{ route('series.show', $series) }}">{{ $series->title }}</a><span aria-hidden="true">/</span><a href="{{ route('series.seasons.show', ['series' => $series, 'season' => $season->season_number]) }}">{{ $season->name ?: 'Temporada '.$season->season_number }}</a><span aria-hidden="true">/</span><span>Capítulo {{ $episode->episode_number }}</span>
                </nav>
                <p class="series-kicker">{{ $series->title }} · {{ $season->name ?: 'Temporada '.$season->season_number }}</p>
                <h1 id="episode-title">Capítulo {{ $episode->episode_number }}: {{ $episode->name }}</h1>
                @if($episode->still_path)<img class="series-episode-page__image" src="{{ $episode->still_url }}" alt="Imagen de {{ $episode->name }}" fetchpriority="high">@endif
                @if($episode->overview)<p class="series-season-overview">{{ $episode->overview }}</p>@endif
                <div class="series-facts"><span>Capítulo {{ $episode->episode_number }}</span>@if($episode->air_date)<span>{{ $episode->air_date->format('d/m/Y') }}</span>@endif @if($episode->duration_minutes)<span>{{ $episode->duration_minutes }} min</span>@endif</div>
                <div class="series-hero__actions"><a class="series-button series-button--secondary" href="{{ route('series.seasons.show', ['series' => $series, 'season' => $season->season_number]) }}">Volver a la temporada</a>@if($episode->torrents->isNotEmpty())<a class="series-button series-button--primary" href="{{ route('downloads.series', ['series' => $series, 'temporada' => $season->id, 'capitulo' => $episode->id]) }}">Ver descargas</a>@endif</div>
            </section>
            <aside class="series-about" aria-labelledby="episode-context">
                <div class="series-about__poster"><img src="{{ $season->poster_url }}" alt="Póster de {{ $season->name ?: 'Temporada '.$season->season_number }}" loading="lazy"></div>
                <h2 id="episode-context">{{ $series->title }}</h2>
                <dl class="series-about__details"><div><dt>Temporada</dt><dd>{{ $season->season_number }}</dd></div><div><dt>Capítulo</dt><dd>{{ $episode->episode_number }}</dd></div></dl>
            </aside>
        </div>
    </article>
@endsection
