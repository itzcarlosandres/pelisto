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

    <div class="flex flex-wrap items-center gap-2 mb-4" role="tablist" aria-label="Métricas del catálogo">
        <button type="button"
                role="tab"
                :aria-selected="(tab === 'downloads').toString()"
                @click="tab = 'downloads'"
                :class="tab === 'downloads' ? 'bg-primary-600 text-white shadow-sm' : 'bg-gray-100 dark:bg-white/5 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-white/10'"
                class="inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-semibold transition-colors cursor-pointer">
            <x-filament::icon icon="heroicon-m-arrow-down-circle" class="w-4 h-4" />
            <span>Más descargados</span>
            <span class="rounded-full bg-black/20 px-2 py-0.5 text-[11px] tabular-nums">{{ $mostDownloaded->count() }}</span>
        </button>

        <button type="button"
                role="tab"
                :aria-selected="(tab === 'popular').toString()"
                @click="tab = 'popular'"
                :class="tab === 'popular' ? 'bg-primary-600 text-white shadow-sm' : 'bg-gray-100 dark:bg-white/5 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-white/10'"
                class="inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-semibold transition-colors cursor-pointer">
            <x-filament::icon icon="heroicon-m-fire" class="w-4 h-4" />
            <span>Populares ahora</span>
            <span class="rounded-full bg-black/20 px-2 py-0.5 text-[11px] tabular-nums">{{ $popularTitles->count() }}</span>
        </button>

        <button type="button"
                role="tab"
                :aria-selected="(tab === 'requests').toString()"
                @click="tab = 'requests'"
                :class="tab === 'requests' ? 'bg-primary-600 text-white shadow-sm' : 'bg-gray-100 dark:bg-white/5 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-white/10'"
                class="inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-semibold transition-colors cursor-pointer">
            <x-filament::icon icon="heroicon-m-sparkles" class="w-4 h-4" />
            <span>Más solicitados</span>
            <span class="rounded-full bg-black/20 px-2 py-0.5 text-[11px] tabular-nums">{{ $requestedTitles->count() }}</span>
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
