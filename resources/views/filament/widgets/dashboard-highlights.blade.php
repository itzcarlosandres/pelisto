<section class="dashboard-workspace" aria-label="Prioridades del catálogo">
    <header class="dashboard-workspace__header">
        <div>
            <h2>El pulso del catálogo</h2>
            <p>Gestiona rendimiento, interés de la audiencia y peticiones desde un mismo lugar.</p>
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

    <div class="dashboard-workspace__streams">
        <section class="dashboard-stream dashboard-stream--wide" aria-labelledby="dashboard-downloads-title">
            <div class="dashboard-stream__header">
                <div class="dashboard-stream__badge dashboard-stream__badge--downloads">
                    <x-filament::icon icon="heroicon-m-arrow-down-circle" />
                </div>
                <div class="dashboard-stream__heading">
                    <h3 id="dashboard-downloads-title">Más descargados</h3>
                    <p>Los títulos que concentran más descargas acumuladas.</p>
                </div>
                <span class="dashboard-stream__counter">{{ $mostDownloaded->count() }} títulos</span>
            </div>

            <ol class="dashboard-stream__list dashboard-stream__list--wide">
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
        </section>

        <section class="dashboard-stream" aria-labelledby="dashboard-popular-title">
            <div class="dashboard-stream__header">
                <div class="dashboard-stream__badge dashboard-stream__badge--popular">
                    <x-filament::icon icon="heroicon-m-fire" />
                </div>
                <div class="dashboard-stream__heading">
                    <h3 id="dashboard-popular-title">Populares ahora</h3>
                    <p>Los títulos con mayor número de visitas.</p>
                </div>
                <span class="dashboard-stream__counter">{{ $popularTitles->count() }} títulos</span>
            </div>

            <ol class="dashboard-stream__list">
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
        </section>

        <section class="dashboard-stream" aria-labelledby="dashboard-requests-title">
            <div class="dashboard-stream__header">
                <div class="dashboard-stream__badge dashboard-stream__badge--requests">
                    <x-filament::icon icon="heroicon-m-sparkles" />
                </div>
                <div class="dashboard-stream__heading">
                    <h3 id="dashboard-requests-title">Más solicitados</h3>
                    <p>Peticiones activas realizadas por la comunidad.</p>
                </div>
                <span class="dashboard-stream__counter">{{ $requestedTitles->count() }} pedidos</span>
            </div>

            <ol class="dashboard-stream__list">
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
        </section>
    </div>
</section>
