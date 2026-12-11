@extends('layouts.app')

@section('content')
    <article class="series-detail">
        <div class="series-shell series-body series-body--with-sidebar">
            <section class="series-episodes" aria-labelledby="season-title">
                <nav class="series-breadcrumb" aria-label="Ruta de navegación">
                    <a href="{{ route('home') }}">Inicio</a><span aria-hidden="true">/</span><a href="{{ route('series.index') }}">Series</a><span aria-hidden="true">/</span><a href="{{ route('series.show', $series) }}">{{ $series->title }}</a><span aria-hidden="true">/</span><span>{{ $season->name ?: 'Temporada '.$season->season_number }}</span>
                </nav>
                <div class="series-section-heading">
                    <div>
                        <p class="series-kicker">{{ $series->title }}</p>
                        <h1 id="season-title">{{ $season->name ?: 'Temporada '.$season->season_number }}</h1>
                    </div>
                    <a class="series-button series-button--secondary" href="{{ route('series.show', $series) }}#episodios">Ver toda la serie</a>
                </div>
                @if($season->overview)<p class="series-season-overview">{{ $season->overview }}</p>@endif
                <div class="series-episode-list">
                    @forelse($season->episodes as $episode)
                        <a class="series-episode" href="{{ route('series.episodes.show', ['series' => $series, 'season' => $season->season_number, 'episode' => $episode->episode_number]) }}">
                            <span class="series-episode__number">{{ str_pad($episode->episode_number, 2, '0', STR_PAD_LEFT) }}</span>
                            <span class="series-episode__image"><img src="{{ $episode->still_url }}" alt="" loading="lazy"></span>
                            <span class="series-episode__info"><strong class="series-episode__title">{{ $episode->name }}</strong><span class="series-episode__meta">Capítulo {{ $episode->episode_number }} @if($episode->duration_minutes) · {{ $episode->duration_minutes }} min @endif</span></span>
                            <x-heroicon-o-arrow-right class="size-5" />
                        </a>
                    @empty
                        <div class="series-empty"><x-heroicon-o-rectangle-stack class="size-8" /><h2>Próximamente</h2><p>Los capítulos de esta temporada todavía no están disponibles.</p></div>
                    @endforelse
                </div>
            </section>
            <aside class="series-about" aria-labelledby="series-context">
                <div class="series-about__poster"><img src="{{ $season->poster_url }}" alt="Póster de {{ $season->name ?: 'Temporada '.$season->season_number }}" loading="lazy"></div>
                <h2 id="series-context">{{ $series->title }}</h2>
                <dl class="series-about__details"><div><dt>Temporada</dt><dd>{{ $season->season_number }}</dd></div><div><dt>Capítulos</dt><dd>{{ $season->episodes->count() }}</dd></div></dl>
            </aside>
        </div>
    </article>
@endsection
