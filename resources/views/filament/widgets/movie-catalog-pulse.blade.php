<x-filament-widgets::widget>
    <section class="movie-catalog-pulse" aria-labelledby="movie-catalog-pulse-title">
        <div class="movie-catalog-pulse__lead">
            <div class="movie-catalog-pulse__icon-wrap">
                <span class="movie-catalog-pulse__icon" aria-hidden="true">
                    <x-heroicon-o-film class="size-6" />
                </span>
                <span class="movie-catalog-pulse__dot" title="Catálogo operativo" aria-hidden="true"></span>
            </div>
            <div class="movie-catalog-pulse__meta">
                <div class="movie-catalog-pulse__header-row">
                    <h2 id="movie-catalog-pulse-title">Catálogo cinematográfico</h2>
                    <span class="movie-catalog-pulse__live-tag">
                        <span class="movie-catalog-pulse__live-pulse"></span>
                        En línea
                    </span>
                </div>
                <p class="movie-catalog-pulse__subtitle">
                    {{ $total }} {{ $total === 1 ? 'película registrada' : 'películas registradas' }} &middot; Última actividad {{ $lastUpdated }}.
                </p>
                <div class="movie-catalog-pulse__bar-wrapper">
                    <div class="movie-catalog-pulse__bar">
                        <div class="movie-catalog-pulse__bar-fill" style="width: {{ $readyPercent }}%"></div>
                    </div>
                    <span class="movie-catalog-pulse__bar-label">{{ $readyPercent }}% con descargas listas</span>
                </div>
            </div>
        </div>

        <div class="movie-catalog-pulse__kpis">
            <div class="movie-catalog-kpi movie-catalog-kpi--total">
                <div class="movie-catalog-kpi__header">
                    <span class="movie-catalog-kpi__icon"><x-heroicon-o-film class="size-3.5" /></span>
                    <span class="movie-catalog-kpi__label">Total</span>
                </div>
                <div class="movie-catalog-kpi__val">{{ $total }}</div>
            </div>

            <div class="movie-catalog-kpi movie-catalog-kpi--published">
                <div class="movie-catalog-kpi__header">
                    <span class="movie-catalog-kpi__icon"><x-heroicon-o-check-circle class="size-3.5" /></span>
                    <span class="movie-catalog-kpi__label">Publicadas</span>
                </div>
                <div class="movie-catalog-kpi__val">{{ $published }}</div>
            </div>

            <div class="movie-catalog-kpi movie-catalog-kpi--ready">
                <div class="movie-catalog-kpi__header">
                    <span class="movie-catalog-kpi__icon"><x-heroicon-o-arrow-down-tray class="size-3.5" /></span>
                    <span class="movie-catalog-kpi__label">Con torrents</span>
                </div>
                <div class="movie-catalog-kpi__val">{{ $ready }}</div>
            </div>

            <div class="movie-catalog-kpi movie-catalog-kpi--drafts">
                <div class="movie-catalog-kpi__header">
                    <span class="movie-catalog-kpi__icon"><x-heroicon-o-pencil-square class="size-3.5" /></span>
                    <span class="movie-catalog-kpi__label">Borradores</span>
                </div>
                <div class="movie-catalog-kpi__val">{{ $drafts }}</div>
            </div>
        </div>
    </section>
</x-filament-widgets::widget>
