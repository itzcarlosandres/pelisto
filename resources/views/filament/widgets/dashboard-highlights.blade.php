<section class="dashboard-workspace" aria-label="Prioridades del catálogo" x-data="{ tab: 'downloads' }">
    <header class="dashboard-workspace__header">
        <div>
            <h2>El pulso del catálogo</h2>
            <p>Rendimiento, interés de la audiencia y peticiones en un solo bloque.</p>
        </div>

        <nav class="dashboard-workspace__actions" aria-label="Acciones rápidas">
            <a href="{{ route('filament.admin.pages.tmdb-importer') }}" class="dashboard-workspace__action dashboard-workspace__action--primary">
                <x-filament::icon icon="heroicon-m-arrow-down-tray" />
                <span>Importar desde TMDB</span>
            </a>
            <a href="{{ route('filament.admin.resources.content-requests.index') }}" class="dashboard-workspace__action">
                <span>Ver pedidos</span>
                <x-filament::icon icon="heroicon-m-arrow-right" />
            </a>
        </nav>
    </header>

    <style>
        .dh-tablist {
            display: inline-flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 4px;
            padding: 4px;
            margin-bottom: 16px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        .dh-tab {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 7px 13px;
            border-radius: 9px;
            border: 1px solid transparent;
            background: transparent;
            color: #94a3b8;
            font-size: 12px;
            font-weight: 600;
            line-height: 1;
            cursor: pointer;
            transition: background-color 150ms ease, color 150ms ease, border-color 150ms ease, box-shadow 150ms ease;
        }
        .dh-tab:hover {
            color: #f8fafc;
            background: rgba(255, 255, 255, 0.05);
        }
        .dh-tab.is-active {
            background: #6366f1;
            border-color: rgba(165, 180, 252, 0.45);
            color: #ffffff;
            box-shadow: 0 4px 14px rgba(99, 102, 241, 0.35);
        }
        .dh-tab__icon {
            width: 15px;
            height: 15px;
            flex-shrink: 0;
        }
        .dh-tab__count {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 20px;
            height: 18px;
            padding: 0 6px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.08);
            font-size: 11px;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
        }
        .dh-tab.is-active .dh-tab__count {
            background: rgba(0, 0, 0, 0.24);
            color: #ffffff;
        }
    </style>

    <div class="dh-tablist" role="tablist" aria-label="Métricas del catálogo">
        <button type="button"
                role="tab"
                class="dh-tab"
                :class="{ 'is-active': tab === 'downloads' }"
                :aria-selected="(tab === 'downloads').toString()"
                @click="tab = 'downloads'">
            <x-filament::icon icon="heroicon-m-arrow-down-circle" class="dh-tab__icon" />
            <span>Más descargados</span>
            <span class="dh-tab__count">{{ $mostDownloaded->count() }}</span>
        </button>

        <button type="button"
                role="tab"
                class="dh-tab"
                :class="{ 'is-active': tab === 'popular' }"
                :aria-selected="(tab === 'popular').toString()"
                @click="tab = 'popular'">
            <x-filament::icon icon="heroicon-m-fire" class="dh-tab__icon" />
            <span>Populares ahora</span>
            <span class="dh-tab__count">{{ $popularTitles->count() }}</span>
        </button>

        <button type="button"
                role="tab"
                class="dh-tab"
                :class="{ 'is-active': tab === 'requests' }"
                :aria-selected="(tab === 'requests').toString()"
                @click="tab = 'requests'">
            <x-filament::icon icon="heroicon-m-sparkles" class="dh-tab__icon" />
            <span>Más solicitados</span>
            <span class="dh-tab__count">{{ $requestedTitles->count() }}</span>
        </button>
    </div>

    <div class="dashboard-stream dashboard-stream--wide">
        <ol class="dashboard-stream__list dashboard-stream__list--wide" x-show="tab === 'downloads'" role="tabpanel">
            @forelse ($mostDownloaded as $item)
                <li>
                    <a href="{{ $item['route'] }}" class="dashboard-media-row">
                        <span class="dashboard-media-row__rank">{{ sprintf('%02d', $loop->iteration) }}</span>
                        <img src="{{ $item['posterUrl'] }}" alt="" class="dashboard-media-row__poster" loading="lazy">
                        <span class="dashboard-media-row__copy">
                            <strong>{{ $item['title'] }}</strong>
                            <span class="dashboard-media-row__tag dashboard-media-row__tag--{{ Str::slug($item['type']) }}">{{ $item['type'] }}</span>
                        </span>
                        <span class="dashboard-media-row__metric">
                            <strong>{{ number_format($item['downloads']) }}</strong>
                            <small>descargas</small>
                        </span>
                        <x-filament::icon icon="heroicon-m-chevron-right" class="dashboard-media-row__arrow" />
                    </a>
                </li>
            @empty
                <li class="dashboard-stream__empty">
                    <x-filament::icon icon="heroicon-o-arrow-down-circle" />
                    <span>Aún no hay descargas registradas en el catálogo.</span>
                </li>
            @endforelse
        </ol>

        <ol class="dashboard-stream__list dashboard-stream__list--wide" x-show="tab === 'popular'" x-cloak role="tabpanel">
            @forelse ($popularTitles as $item)
                <li>
                    <a href="{{ $item['route'] }}" class="dashboard-media-row">
                        <span class="dashboard-media-row__rank">{{ sprintf('%02d', $loop->iteration) }}</span>
                        <img src="{{ $item['posterUrl'] }}" alt="" class="dashboard-media-row__poster" loading="lazy">
                        <span class="dashboard-media-row__copy">
                            <strong>{{ $item['title'] }}</strong>
                            <span class="dashboard-media-row__tag dashboard-media-row__tag--{{ Str::slug($item['type']) }}">{{ $item['type'] }}</span>
                        </span>
                        <span class="dashboard-media-row__metric">
                            <strong>{{ number_format($item['views']) }}</strong>
                            <small>vistas</small>
                        </span>
                        <x-filament::icon icon="heroicon-m-chevron-right" class="dashboard-media-row__arrow" />
                    </a>
                </li>
            @empty
                <li class="dashboard-stream__empty">
                    <x-filament::icon icon="heroicon-o-chart-bar" />
                    <span>La popularidad aparecerá a medida que se registren visitas.</span>
                </li>
            @endforelse
        </ol>

        <ol class="dashboard-stream__list dashboard-stream__list--wide" x-show="tab === 'requests'" x-cloak role="tabpanel">
            @forelse ($requestedTitles as $item)
                <li>
                    <a href="{{ $item['route'] }}" class="dashboard-media-row">
                        <span class="dashboard-media-row__rank">{{ sprintf('%02d', $loop->iteration) }}</span>
                        <img src="{{ $item['posterUrl'] }}" alt="" class="dashboard-media-row__poster" loading="lazy">
                        <span class="dashboard-media-row__copy">
                            <strong>{{ $item['title'] }}</strong>
                            <span class="dashboard-media-row__tag dashboard-media-row__tag--{{ Str::slug($item['type']) }}">{{ $item['type'] }}</span>
                        </span>
                        <span class="dashboard-media-row__metric">
                            <strong>{{ number_format($item['requests']) }}</strong>
                            <small>pedidos</small>
                        </span>
                        <x-filament::icon icon="heroicon-m-chevron-right" class="dashboard-media-row__arrow" />
                    </a>
                </li>
            @empty
                <li class="dashboard-stream__empty">
                    <x-filament::icon icon="heroicon-o-check-circle" />
                    <span>No hay pedidos pendientes de la comunidad en este momento.</span>
                </li>
            @endforelse
        </ol>
    </div>
</section>
