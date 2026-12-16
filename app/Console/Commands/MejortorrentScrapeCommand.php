<?php

namespace App\Console\Commands;

use App\Services\Scraper\CinecalidadImporter;
use App\Services\Scraper\MejortorrentImporter;
use App\Services\SettingsService;
use Illuminate\Console\Command;
use Throwable;

class MejortorrentScrapeCommand extends Command
{
    /**
     * El nombre y firma del comando de consola.
     *
     * @var string
     */
    protected $signature = 'mejortorrent:scrape
                            {--type=movies : Tipo de contenido a procesar (movies, series, all)}
                            {--limit=6 : Cantidad de aportes a procesar}
                            {--movies-limit= : Cantidad específica de películas a publicar}
                            {--series-limit= : Cantidad específica de series a publicar}
                            {--quality=all : Calidad a buscar (all, hd, 4k)}
                            {--url= : URL específica de una película o serie a importar}
                            {--from-settings : Leer tipo, límites y calidad desde la configuración del panel admin}';

    /**
     * La descripción del comando.
     *
     * @var string
     */
    protected $description = 'Rastrea e importa películas y series torrent en español desde MejorTorrent / DonTorrent';

    /**
     * Ejecuta el comando de consola.
     */
    public function handle(MejortorrentImporter $importer, SettingsService $settings): int
    {
        $fromSettings = (bool) $this->option('from-settings');
        $type = $fromSettings
            ? strtolower((string) $settings->get('mejortorrent_cron_type', 'all'))
            : strtolower((string) $this->option('type'));
        $quality = $fromSettings
            ? (string) $settings->get('mejortorrent_cron_quality', 'all')
            : (string) $this->option('quality');

        $this->components->info("🎬 Iniciando Scraper MejorTorrent / DonTorrent (Modo: {$type})...");

        $specificUrl = (string) $this->option('url');
        if (! empty($specificUrl)) {
            $this->line("<fg=cyan>Importando aporte desde URL:</> {$specificUrl}");

            if (str_contains($specificUrl, '/series') || str_contains($specificUrl, '/serie/')) {
                $item = $importer->importSeriesByUrl($specificUrl, true);
            } else {
                $item = $importer->importMovieByUrl($specificUrl, true);
            }

            if ($item) {
                $this->components->info("✓ Aporte importado con éxito: [{$item->id}] {$item->title}");

                return self::SUCCESS;
            }

            $this->components->error('✗ No se pudo importar desde la URL proporcionada.');

            return self::FAILURE;
        }

        $limit = max(1, (int) $this->option('limit'));
        $moviesLimit = $fromSettings
            ? max(0, min(50, (int) $settings->get('mejortorrent_cron_movies_limit', '3')))
            : ($this->option('movies-limit') !== null ? max(0, (int) $this->option('movies-limit')) : (int) ceil($limit / 2));
        $seriesLimit = $fromSettings
            ? max(0, min(50, (int) $settings->get('mejortorrent_cron_series_limit', '3')))
            : ($this->option('series-limit') !== null ? max(0, (int) $this->option('series-limit')) : (int) ceil($limit / 2));

        $moviesImported = 0;
        $seriesImported = 0;

        try {
            if ($type === 'series') {
                $count = $fromSettings || $this->option('series-limit') !== null ? $seriesLimit : $limit;
                if ($count > 0) {
                    $this->line("<fg=cyan>Sincronizando últimas series</> (Límite: {$count}, calidad: {$quality})...");
                    $res = $importer->syncLatestSeries($count, $quality);
                    $seriesImported = (int) ($res['imported'] ?? 0);
                }
                $this->components->info("✓ Sincronización finalizada: {$seriesImported} series nuevas importadas.");
            } elseif ($type === 'all') {
                $this->line("<fg=cyan>Sincronizando novedades mixtas</> ({$moviesLimit} películas, {$seriesLimit} series, calidad: {$quality})...");
                if ($moviesLimit > 0) {
                    $resMovies = $importer->syncLatestMovies($moviesLimit, $quality);
                    $moviesImported = (int) ($resMovies['imported'] ?? 0);
                }
                if ($seriesLimit > 0) {
                    $resSeries = $importer->syncLatestSeries($seriesLimit, $quality);
                    $seriesImported = (int) ($resSeries['imported'] ?? 0);
                }
                $this->components->info("✓ Novedades importadas: {$moviesImported} películas, {$seriesImported} series.");
            } else {
                $count = $fromSettings || $this->option('movies-limit') !== null ? $moviesLimit : $limit;
                if ($count > 0) {
                    $this->line("<fg=cyan>Sincronizando últimas películas</> (Límite: {$count}, calidad: {$quality})...");
                    $res = $importer->syncLatestMovies($count, $quality);
                    $moviesImported = (int) ($res['imported'] ?? 0);
                }
                $this->components->info("✓ Sincronización finalizada: {$moviesImported} películas nuevas importadas.");
            }

            $cinecalidadImported = 0;
            if ($fromSettings) {
                $cinecalidadLimit = max(0, min(20, (int) $settings->get('cinecalidad_cron_limit', '0')));
                if ($cinecalidadLimit > 0) {
                    $this->line("<fg=green>Sincronizando estrenos Cinecalidad (LAT)</> (Límite: {$cinecalidadLimit})...");
                    $resCine = app(CinecalidadImporter::class)->syncLatestMovies($cinecalidadLimit);
                    $cinecalidadImported = (int) ($resCine['imported'] ?? 0);
                }

                $settings->set('mejortorrent_cron_last_run', json_encode([
                    'ran_at' => now()->format('d/m/Y H:i'),
                    'movies_imported' => $moviesImported + $cinecalidadImported,
                    'series_imported' => $seriesImported,
                    'status' => 'ok',
                    'message' => "Importadas {$moviesImported} películas CAS, {$cinecalidadImported} Cinecalidad LAT y {$seriesImported} series.",
                ], JSON_UNESCAPED_UNICODE));
            }

            return self::SUCCESS;
        } catch (Throwable $exception) {
            if ($fromSettings) {
                $settings->set('mejortorrent_cron_last_run', json_encode([
                    'ran_at' => now()->format('d/m/Y H:i'),
                    'movies_imported' => $moviesImported,
                    'series_imported' => $seriesImported,
                    'status' => 'error',
                    'message' => $exception->getMessage(),
                ], JSON_UNESCAPED_UNICODE));
            }
            $this->components->error('✗ Error durante la sincronización: '.$exception->getMessage());

            return self::FAILURE;
        }
    }
}
