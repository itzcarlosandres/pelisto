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

    <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin-bottom:16px;" role="tablist" aria-label="Métricas del catálogo">
        <button type="button"
                role="tab"
                :aria-selected="(tab === 'downloads').toString()"
                @click="tab = 'downloads'"
                :style="tab === 'downloads'
                    ? 'background:#6366f1;color:#ffffff;border:1px solid rgba(129,140,248,0.6);box-shadow:0 6px 18px rgba(99,102,241,0.35);'
                    : 'background:rgba(255,255,255,0.05);color:#cbd5e1;border:1px solid rgba(255,255,255,0.1);'"
                style="display:inline-flex;align-items:center;gap:8px;border-radius:10px;padding:8px 14px;font-size:12px;font-weight:600;cursor:pointer;transition:all 150ms ease;">
            <x-filament::icon icon="heroicon-m-arrow-down-circle" style="width:16px;height:16px;" />
            <span>Más descargados</span>
            <span style="border-radius:999px;background:rgba(0,0,0,0.28);padding:2px 8px;font-size:11px;font-variant-numeric:tabular-nums;">{{ $mostDownloaded->count() }}</span>
        </button>

        <button type="button"
                role="tab"
                :aria-selected="(tab === 'popular').toString()"
                @click="tab = 'popular'"
                :style="tab === 'popular'
                    ? 'background:#6366f1;color:#ffffff;border:1px solid rgba(129,140,248,0.6);box-shadow:0 6px 18px rgba(99,102,241,0.35);'
                    : 'background:rgba(255,255,255,0.05);color:#cbd5e1;border:1px solid rgba(255,255,255,0.1);'"
                style="display:inline-flex;align-items:center;gap:8px;border-radius:10px;padding:8px 14px;font-size:12px;font-weight:600;cursor:pointer;transition:all 150ms ease;">
            <x-filament::icon icon="heroicon-m-fire" style="width:16px;height:16px;" />
            <span>Populares ahora</span>
            <span style="border-radius:999px;background:rgba(0,0,0,0.28);padding:2px 8px;font-size:11px;font-variant-numeric:tabular-nums;">{{ $popularTitles->count() }}</span>
        </button>

        <button type="button"
                role="tab"
                :aria-selected="(tab === 'requests').toString()"
                @click="tab = 'requests'"
                :style="tab === 'requests'
                    ? 'background:#6366f1;color:#ffffff;border:1px solid rgba(129,140,248,0.6);box-shadow:0 6px 18px rgba(99,102,241,0.35);'
                    : 'background:rgba(255,255,255,0.05);color:#cbd5e1;border:1px solid rgba(255,255,255,0.1);'"
                style="display:inline-flex;align-items:center;gap:8px;border-radius:10px;padding:8px 14px;font-size:12px;font-weight:600;cursor:pointer;transition:all 150ms ease;">
            <x-filament::icon icon="heroicon-m-sparkles" style="width:16px;height:16px;" />
            <span>Más solicitados</span>
            <span style="border-radius:999px;background:rgba(0,0,0,0.28);padding:2px 8px;font-size:11px;font-variant-numeric:tabular-nums;">{{ $requestedTitles->count() }}</span>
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
