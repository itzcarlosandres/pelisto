@extends('layouts.app')

@php
    $backdropImage = ($item->backdrop_path ? $item->backdrop_url : null) ?: ($item->poster_path ? $item->poster_url : null);
@endphp

@section('content')
<article class="download-page" x-data="movieActions">
    <div class="download-page__backdrop" aria-hidden="true">
        @if($backdropImage)
            <img src="{{ $backdropImage }}" alt="" class="download-page__backdrop-image" fetchpriority="high" decoding="async">
        @endif
        <div class="download-page__backdrop-shade"></div>
    </div>

    <div class="site-shell download-shell">
        <nav class="series-breadcrumb" aria-label="Ruta de navegación">
            <a href="{{ route('home') }}">Inicio</a><span aria-hidden="true">/</span><a href="{{ $backUrl }}">{{ $item->title }}</a><span aria-hidden="true">/</span><span aria-current="page">Descargas</span>
        </nav>

        <header class="download-heading">
            <div class="download-poster-wrap">
                <img src="{{ $item->poster_url }}" alt="" class="download-poster" width="104" height="156">
                <div class="download-poster-glow" aria-hidden="true"></div>
            </div>
            <div class="download-heading__info">
                <div class="download-heading__meta-row">
                    <span class="download-heading__badge">
                        <x-heroicon-s-arrow-down-tray class="size-3" />
                        <span>Zona de descarga</span>
                    </span>
                    @if($item->release_year ?? $item->first_air_year)
                        <span class="download-heading__year">{{ $item->release_year ?? $item->first_air_year }}</span>
                    @endif
                </div>
                <h1>{{ $site['downloads_title'] }}</h1>
                <p class="download-title">{{ $item->title }}</p>
                <p class="download-context">{{ $context }}</p>
                <div class="download-heading__actions">
                    <a href="{{ $backUrl }}" class="download-back-btn">
                        <x-heroicon-o-arrow-left class="size-4" />
                        <span>Volver a la ficha</span>
                    </a>
                </div>
            </div>
        </header>

        @php
            $hasTorrents = $torrents->isNotEmpty();
            $hasDirect = isset($downloadLinks) && $downloadLinks->isNotEmpty();
            $defaultTab = $hasTorrents ? 'torrent' : ($hasDirect ? 'direct' : 'torrent');
        @endphp
        <div class="download-layout" x-data="{ activeTab: '{{ $defaultTab }}' }">
        <section aria-labelledby="download-options-title" class="download-options">
            @if($hasTorrents && $hasDirect)
                <div class="download-source-tabs" role="tablist">
                    <button type="button" 
                            class="download-source-tab" 
                            :class="{ 'download-source-tab--active': activeTab === 'torrent' }"
                            @click="activeTab = 'torrent'">
                        <x-heroicon-o-arrow-down-tray class="size-4" />
                        <span>Torrent / P2P</span>
                        <span class="text-[11px] opacity-75">({{ $torrents->count() }})</span>
                    </button>
                    <button type="button" 
                            class="download-source-tab" 
                            :class="{ 'download-source-tab--active': activeTab === 'direct' }"
                            @click="activeTab = 'direct'">
                        <x-heroicon-o-cloud-arrow-down class="size-4" />
                        <span>Descarga Directa (Cloud)</span>
                        <span class="text-[11px] opacity-75">({{ $downloadLinks->count() }})</span>
                    </button>
                </div>
            @endif

            <div x-show="activeTab === 'torrent'">
                <div class="section-heading">
                    <h2 id="download-options-title">Elige tu versión Torrent</h2>
                    <span class="download-count-badge">{{ $torrents->count() }} {{ $torrents->count() === 1 ? 'versión' : 'versiones' }}</span>
                </div>
                @if($torrents->isEmpty())
                    <div class="catalog-empty compact">
                        <x-heroicon-o-arrow-down-tray class="size-8" />
                        <h3>Enlaces próximamente</h3>
                        <p>Aún no hay descargas disponibles para esta selección. Puedes volver a la ficha y explorar otros títulos.</p>
                        <a href="{{ $backUrl }}" class="series-button series-button--secondary">Volver a la ficha</a>
                    </div>
                @else
                    <div class="torrent-list">
                    @foreach($torrents as $torrent)
                    <section class="download-version" id="enlace-{{ $torrent->id }}" aria-labelledby="version-{{ $torrent->id }}">
                        <div class="download-version__header">
                            <div class="download-version__heading">
                                <h3 id="version-{{ $torrent->id }}">{{ $torrent->quality }}</h3>
                                @if($site['downloads_show_verified'] && $torrent->is_verified)
                                    <span class="torrent-verified">
                                        <x-heroicon-s-check-badge class="size-3.5" />
                                        <span>Verificado</span>
                                    </span>
                                @endif
                            </div>
                            @if($torrent->series_id && !request()->filled('capitulo') && !request()->filled('temporada'))
                                <p class="download-context">
                                    @if($torrent->episode)
                                        Temporada {{ $torrent->season?->season_number ?? $torrent->episode->season?->season_number }} · Capítulo {{ $torrent->episode->episode_number }} — {{ $torrent->episode->name }}
                                    @elseif($torrent->season)
                                        Temporada {{ $torrent->season->season_number }} completa
                                    @else
                                        Serie completa
                                    @endif
                                </p>
                            @endif
                        </div>

                        <dl class="download-metadata">
                            @if($site['downloads_show_size'] && $torrent->file_size)
                                <div class="download-meta-item">
                                    <dt>
                                        <x-heroicon-o-circle-stack class="size-3.5 meta-icon" />
                                        <span>Tamaño</span>
                                    </dt>
                                    <dd>{{ $torrent->file_size }}</dd>
                                </div>
                            @endif
                            @if($site['downloads_show_codec'] && $torrent->codec)
                                <div class="download-meta-item">
                                    <dt>
                                        <x-heroicon-o-film class="size-3.5 meta-icon" />
                                        <span>Vídeo</span>
                                    </dt>
                                    <dd>{{ $torrent->codec }}</dd>
                                </div>
                            @endif
                            @if($site['downloads_show_languages'] && $torrent->audio_languages)
                                <div class="download-meta-item">
                                    <dt>
                                        <x-heroicon-o-speaker-wave class="size-3.5 meta-icon" />
                                        <span>Audio</span>
                                    </dt>
                                    <dd>{{ implode(', ', $torrent->audio_languages) }}</dd>
                                </div>
                            @endif
                            @if($site['downloads_show_subtitles'] && $torrent->subtitles)
                                <div class="download-meta-item">
                                    <dt>
                                        <x-heroicon-o-chat-bubble-bottom-center-text class="size-3.5 meta-icon" />
                                        <span>Subtítulos</span>
                                    </dt>
                                    <dd>{{ implode(', ', $torrent->subtitles) }}</dd>
                                </div>
                            @endif
                            @if($site['downloads_show_seeders'])
                                <div class="download-meta-item">
                                    <dt>
                                        <span class="seeders-dot {{ $torrent->seeders_count > 0 ? 'is-active' : '' }}"></span>
                                        <span>Seeders</span>
                                    </dt>
                                    <dd>{{ number_format($torrent->seeders_count) }}</dd>
                                </div>
                            @endif
                        </dl>

                        <div class="download-version__actions">
                            <div class="download-actions__main">
                                @can('torrent_downloads')
                                @if($torrent->safe_magnet_link)
                                    <a class="series-button series-button--primary" href="{{ $torrent->safe_magnet_link }}" @click="trackDownload({{ $torrent->id }})">
                                        <x-heroicon-s-arrow-up-right class="size-4" />
                                        <span>Abrir magnet</span>
                                        <span class="sr-only"> {{ $torrent->quality }}</span>
                                    </a>
                                    <button class="series-button series-button--secondary" type="button" @click="copyMagnet(@js($torrent->safe_magnet_link))">
                                        <x-heroicon-o-square-2-stack class="size-4" />
                                        <span>Copiar magnet</span>
                                        <span class="sr-only"> {{ $torrent->quality }}</span>
                                    </button>
                                @endif
                                @if($torrent->torrent_file_path)
                                    <a class="series-button series-button--secondary" href="{{ route('downloads.file', $torrent) }}">
                                        <x-heroicon-o-arrow-down-tray class="size-4" />
                                        <span>Archivo .torrent</span>
                                        <span class="sr-only"> {{ $torrent->quality }}</span>
                                    </a>
                                @endif
                                @else
                                <a class="series-button series-button--secondary" href="{{ route('membership.index') }}">
                                    <x-heroicon-o-lock-closed class="size-4" />
                                    <span>Descarga para miembros</span>
                                </a>
                                @endcan
                            </div>
                            @if(!$torrent->safe_magnet_link && !$torrent->torrent_file_path)
                                <p class="download-context">Enlace pendiente de publicación.</p>
                            @endif
                            @if($site['downloads_allow_reports'])
                                <button class="download-report" type="button" @click="openReport({{ $torrent->id }})">
                                    <x-heroicon-o-flag class="size-3.5" />
                                    <span>Reportar enlace</span>
                                    <span class="sr-only"> {{ $torrent->quality }}</span>
                                </button>
                            @endif
                        </div>
                    </section>
                    @endforeach
                    </div>
                @endif
            </div>

            @if($hasDirect)
                @can('direct_downloads')
                <div x-show="activeTab === 'direct'" x-cloak>
                    <div class="section-heading">
                        <h2>Servidores Cloud (Descarga Directa)</h2>
                        <span class="download-count-badge">{{ $downloadLinks->count() }} {{ $downloadLinks->count() === 1 ? 'enlace' : 'enlaces' }}</span>
                    </div>
                    <div class="direct-links-list">
                        @foreach($downloadLinks as $link)
                            @php
                                $serverLower = strtolower($link->server);
                                $iconClass = match(true) {
                                    str_contains($serverLower, 'mega') => 'direct-server-icon--mega',
                                    str_contains($serverLower, 'mediafire') => 'direct-server-icon--mediafire',
                                    str_contains($serverLower, 'drive') => 'direct-server-icon--drive',
                                    str_contains($serverLower, '1fichier') => 'direct-server-icon--1fichier',
                                    str_contains($serverLower, 'qiwi') => 'direct-server-icon--qiwi',
                                    str_contains($serverLower, 'terabox') => 'direct-server-icon--terabox',
                                    default => 'direct-server-icon--default',
                                };
                                $letter = substr($link->server, 0, 1);
                            @endphp
                            <div class="direct-link-card">
                                <div class="direct-link-card__lead">
                                    <div class="direct-server-icon {{ $iconClass }}">
                                        {{ $letter }}
                                    </div>
                                    <div class="direct-link-card__info">
                                        <div class="direct-link-card__title-row">
                                            <span class="direct-link-card__server-name">{{ $link->server }}</span>
                                            <span class="direct-meta-chip font-bold text-white bg-indigo-500/20 text-indigo-300">{{ $link->quality }}</span>
                                        </div>
                                        <div class="direct-link-card__meta-chips">
                                            @if($link->file_size)
                                                <span class="direct-meta-chip">{{ $link->file_size }}</span>
                                            @endif
                                            @if($link->parts_count > 1)
                                                <span class="direct-meta-chip">{{ $link->parts_count }} partes</span>
                                            @endif
                                            @if($link->password)
                                                <span class="direct-meta-chip" title="Contraseña">Pass: {{ $link->password }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                                <div class="direct-link-card__actions">
                                    <a href="{{ $link->url }}" target="_blank" rel="noopener noreferrer nofollow" class="direct-btn direct-btn--primary">
                                        <x-heroicon-o-arrow-top-right-on-square class="size-4" />
                                        <span>Descargar</span>
                                    </a>
                                    <button type="button" class="direct-btn direct-btn--secondary" @click="navigator.clipboard.writeText('{{ $link->url }}'); alert('Enlace copiado al portapapeles')">
                                        <x-heroicon-o-clipboard-document class="size-4" />
                                        <span>Copiar</span>
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
                @else
                <div x-show="activeTab === 'direct'" x-cloak>
                    @include('partials.membership-locked', ['title' => 'Descarga directa para miembros', 'description' => 'Los enlaces de servidores cloud (Mega, Drive, Mediafire…) están disponibles para miembros. El magnet y el archivo .torrent también requieren membresía.'])
                </div>
                @endcan
            @endif
        </section>
        @if(filled($site['downloads_instructions']))
            <aside class="download-help" aria-labelledby="download-help-title">
                <div class="download-help__header">
                    <div class="download-help__icon-wrap">
                        <x-heroicon-o-information-circle class="size-5" />
                    </div>
                    <h2 id="download-help-title">Antes de descargar</h2>
                </div>
                <p class="download-help__text">{{ $site['downloads_instructions'] }}</p>
                <div class="download-help__tip">
                    <x-heroicon-o-shield-check class="size-4 text-emerald-400" />
                    <span>Enlaces verificados por la comunidad</span>
                </div>
            </aside>
        @endif
    </div>
    </div>
    <div class="site-toast" role="status" x-show="message" x-cloak x-text="message"></div>
    @if($site['downloads_allow_reports']) @include('partials.report-dialog') @endif
</article>
@endsection
