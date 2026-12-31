<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\ImportMovieJob;
use App\Jobs\ImportSeriesJob;
use App\Jobs\SyncMoviesJob;
use App\Jobs\SyncSeriesJob;
use App\Models\Movie;
use App\Models\Series;
use App\Services\Scraper\ImportTracker;
use App\Services\Scraper\MejortorrentClient;
use App\Services\Scraper\MejortorrentImporter;
use App\Services\SettingsService;
use App\Support\SafeScraperUrl;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class MejortorrentApiController extends Controller
{
    public function __construct(
        protected MejortorrentImporter $importer,
        protected SettingsService $settings
    ) {}

    /**
     * Retorna el catálogo paginado de películas en vivo.
     */
    public function getMovies(Request $request): JsonResponse
    {
        $page = max(1, (int) $request->input('page', 1));
        $quality = (string) $request->input('quality', 'all');

        try {
            $data = $this->importer->getMoviesCatalog($page, true, $quality);

            return response()->json([
                'success' => true,
                'items' => $data['items'],
                'pagination' => $data['pagination'],
                'quality' => $data['quality'],
            ]);
        } catch (\Throwable $e) {
            Log::error("MejortorrentApiController getMovies error: {$e->getMessage()}");

            return response()->json([
                'success' => false,
                'message' => 'Error al obtener películas del catálogo en vivo: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Retorna el catálogo paginado de series en vivo.
     */
    public function getSeries(Request $request): JsonResponse
    {
        $page = max(1, (int) $request->input('page', 1));
        $quality = (string) $request->input('quality', 'all');

        try {
            $data = $this->importer->getSeriesCatalog($page, true, $quality);

            return response()->json([
                'success' => true,
                'items' => $data['items'],
                'pagination' => $data['pagination'],
                'quality' => $data['quality'],
            ]);
        } catch (\Throwable $e) {
            Log::error("MejortorrentApiController getSeries error: {$e->getMessage()}");

            return response()->json([
                'success' => false,
                'message' => 'Error al obtener series del catálogo en vivo: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtiene la página solicitada del catálogo de documentales en vivo.
     */
    public function getDocumentales(Request $request): JsonResponse
    {
        $page = max(1, (int) $request->input('page', 1));

        try {
            $data = $this->importer->getDocumentalesCatalog($page, true);

            return response()->json([
                'success' => true,
                'items' => $data['items'],
                'pagination' => $data['pagination'],
                'quality' => $data['quality'],
            ]);
        } catch (\Throwable $e) {
            Log::error("MejortorrentApiController getDocumentales error: {$e->getMessage()}");

            return response()->json([
                'success' => false,
                'message' => 'Error al obtener documentales del catálogo en vivo: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Encola la importación de una película individual por su URL.
     */
    public function importMovie(Request $request, ImportTracker $tracker): JsonResponse
    {
        $url = trim((string) $request->input('url'));
        $baseUrl = app(MejortorrentClient::class)->getBaseUrl();
        if (! SafeScraperUrl::isAllowed($url, $baseUrl)) {
            return response()->json(['success' => false, 'message' => 'La URL proporcionada no es válida o no pertenece al portal configurado.'], 422);
        }

        $quality = (string) $request->input('quality', 'all');
        if (! $request->boolean('force') && ($existing = $this->findExistingByUrl($url, 'movie', $quality))) {
            return response()->json([
                'success' => false,
                'already_imported' => true,
                'existing_title' => $existing->title,
                'message' => "La película «{$existing->title}» ya fue importada en tu catálogo.",
            ], 409);
        }

        $trackingId = (string) Str::uuid();
        $tracker->queue($trackingId, 'movie', $url);

        try {
            ImportMovieJob::dispatch($url, $trackingId);
        } catch (\Throwable $e) {
            $tracker->failed($trackingId, 'No se pudo encolar la importación: '.$e->getMessage());
            Log::error("MejortorrentApiController importMovie dispatch error: {$e->getMessage()}");

            return response()->json(['success' => false, 'message' => 'No se pudo encolar la importación.'], 500);
        }

        return response()->json([
            'success' => true,
            'queued' => true,
            'tracking_id' => $trackingId,
            'message' => 'Película en cola de importación.',
        ]);
    }

    /**
     * Encola la importación de una serie individual por su URL con sus temporadas y episodios.
     */
    public function importSeries(Request $request, ImportTracker $tracker): JsonResponse
    {
        $url = trim((string) $request->input('url'));
        $baseUrl = app(MejortorrentClient::class)->getBaseUrl();
        if (! SafeScraperUrl::isAllowed($url, $baseUrl)) {
            return response()->json(['success' => false, 'message' => 'La URL proporcionada no es válida o no pertenece al portal configurado.'], 422);
        }

        $force = $request->boolean('force');
        if (! $force && ($existing = $this->findExistingByUrl($url, 'series'))) {
            return response()->json([
                'success' => false,
                'already_imported' => true,
                'existing_title' => $existing->title,
                'message' => "La serie «{$existing->title}» ya fue importada en tu catálogo.",
            ], 409);
        }

        $trackingId = (string) Str::uuid();
        $tracker->queue($trackingId, 'series', $url);

        try {
            ImportSeriesJob::dispatch($url, $trackingId, ! $force);
        } catch (\Throwable $e) {
            $tracker->failed($trackingId, 'No se pudo encolar la importación: '.$e->getMessage());
            Log::error("MejortorrentApiController importSeries dispatch error: {$e->getMessage()}");

            return response()->json(['success' => false, 'message' => 'No se pudo encolar la importación.'], 500);
        }

        return response()->json([
            'success' => true,
            'queued' => true,
            'tracking_id' => $trackingId,
            'message' => 'Serie en cola de importación.',
        ]);
    }

    /**
     * Consulta el estado de una importación o sincronización encolada.
     */
    public function importStatus(string $id, ImportTracker $tracker): JsonResponse
    {
        $status = $tracker->status($id);

        if ($status === null) {
            return response()->json(['success' => false, 'message' => 'Estado no encontrado o caducado.'], 404);
        }

        return response()->json(['success' => true, 'status' => $status]);
    }

    public function recentImports(ImportTracker $tracker): JsonResponse
    {
        return response()->json([
            'success' => true,
            'items' => $tracker->recent(),
        ]);
    }

    public function clearCompletedImports(ImportTracker $tracker): JsonResponse
    {
        $tracker->clearCompleted();

        return response()->json(['success' => true]);
    }

    /**
     * Encola la sincronización de un lote de últimas películas.
     */
    public function syncMovies(Request $request, ImportTracker $tracker): JsonResponse
    {
        $limit = max(1, min(20, (int) $request->input('limit', 6)));
        $quality = (string) $request->input('quality', 'all');

        $trackingId = (string) Str::uuid();
        $tracker->queue($trackingId, 'sync-movies', "Lote de {$limit} películas");

        try {
            SyncMoviesJob::dispatch($limit, $quality, $trackingId);
        } catch (\Throwable $e) {
            $tracker->failed($trackingId, 'No se pudo encolar la sincronización: '.$e->getMessage());
            Log::error("MejortorrentApiController syncMovies dispatch error: {$e->getMessage()}");

            return response()->json(['success' => false, 'message' => 'No se pudo encolar la sincronización.'], 500);
        }

        return response()->json([
            'success' => true,
            'queued' => true,
            'tracking_id' => $trackingId,
            'message' => 'Sincronización de películas en cola.',
        ]);
    }

    /**
     * Encola la sincronización de un lote de últimas series.
     */
    public function syncSeries(Request $request, ImportTracker $tracker): JsonResponse
    {
        $limit = max(1, min(10, (int) $request->input('limit', 4)));
        $quality = (string) $request->input('quality', 'all');

        $trackingId = (string) Str::uuid();
        $tracker->queue($trackingId, 'sync-series', "Lote de {$limit} series");

        try {
            SyncSeriesJob::dispatch($limit, $quality, $trackingId);
        } catch (\Throwable $e) {
            $tracker->failed($trackingId, 'No se pudo encolar la sincronización: '.$e->getMessage());
            Log::error("MejortorrentApiController syncSeries dispatch error: {$e->getMessage()}");

            return response()->json(['success' => false, 'message' => 'No se pudo encolar la sincronización.'], 500);
        }

        return response()->json([
            'success' => true,
            'queued' => true,
            'tracking_id' => $trackingId,
            'message' => 'Sincronización de series en cola.',
        ]);
    }

    /**
     * Escanea series incompletas (capítulos sin torrent o huecos 1..N) y encola su actualización en lote pequeño.
     */
    public function scanIncompleteSeries(Request $request, ImportTracker $tracker): JsonResponse
    {
        $defaultLimit = max(1, min(15, (int) $this->settings->get('mejortorrent_sync_episodes_limit', '3')));
        $limit = max(1, min(15, (int) $request->input('limit', $defaultLimit)));
        $respectCooldown = ! $request->boolean('force');

        $incomplete = $this->importer->findIncompleteSeries($limit, $respectCooldown);

        if (empty($incomplete)) {
            return response()->json([
                'success' => true,
                'queued_count' => 0,
                'items' => [],
                'message' => 'No se detectaron series con capítulos faltantes pendientes de revisión.',
            ]);
        }

        $queuedItems = [];
        foreach ($incomplete as $entry) {
            /** @var Series $series */
            $series = $entry['series'];
            Cache::put("scraper_series_incomplete_check:{$series->id}", true, now()->addHours(6));

            if ((bool) $this->settings->get('mejortorrent_sync_episodes_tmdb', true)) {
                $this->importer->enrichIncompleteEpisodesFromTmdb($series);
            }

            foreach ($entry['urls'] as $url) {
                $trackingId = (string) Str::uuid();
                $tracker->queue($trackingId, 'series', $url, "{$series->title} (capítulos faltantes)");
                ImportSeriesJob::dispatch($url, $trackingId, false);

                $queuedItems[] = [
                    'tracking_id' => $trackingId,
                    'series_id' => $series->id,
                    'title' => $series->title,
                    'url' => $url,
                    'reason' => $entry['reason'],
                ];
            }
        }

        return response()->json([
            'success' => true,
            'queued_count' => count($queuedItems),
            'items' => $queuedItems,
            'message' => count($queuedItems).' serie(s) incompleta(s) encolada(s) para buscar capítulos faltantes.',
        ]);
    }

    /**
     * Obtiene los ajustes actuales del scraper.
     */
    public function getSettings(): JsonResponse
    {
        $lastRun = json_decode((string) $this->settings->get('mejortorrent_cron_last_run', ''), true);

        return response()->json([
            'success' => true,
            'settings' => [
                'mejortorrent_base_url' => $this->settings->get('mejortorrent_base_url', 'https://dontorrent.tips'),
                'flaresolverr_url' => $this->settings->get('flaresolverr_url', ''),
                'mejortorrent_cf_clearance' => $this->settings->get('mejortorrent_cf_clearance', ''),
                'scraper_proxy_mode' => $this->settings->get('scraper_proxy_mode', 'off'),
                'scraper_proxy_list' => $this->settings->get('scraper_proxy_list', ''),
                'scraper_request_delay_ms' => (int) $this->settings->get('scraper_request_delay_ms', 2500),
                'scraper_max_retries' => (int) $this->settings->get('scraper_max_retries', 3),
                'mejortorrent_cron_enabled' => (bool) $this->settings->get('mejortorrent_cron_enabled', false),
                'mejortorrent_cron_frequency' => $this->settings->get('mejortorrent_cron_frequency', 'everyTwoHours'),
                'mejortorrent_cron_type' => $this->settings->get('mejortorrent_cron_type', 'all'),
                'mejortorrent_cron_movies_limit' => (int) $this->settings->get('mejortorrent_cron_movies_limit', '3'),
                'mejortorrent_cron_series_limit' => (int) $this->settings->get('mejortorrent_cron_series_limit', '3'),
                'mejortorrent_cron_quality' => $this->settings->get('mejortorrent_cron_quality', 'all'),
                'cinecalidad_auto_cross' => (bool) $this->settings->get('cinecalidad_auto_cross', true),
                'cinecalidad_cron_limit' => (int) $this->settings->get('cinecalidad_cron_limit', '0'),
                'mejortorrent_sync_episodes_enabled' => (bool) $this->settings->get('mejortorrent_sync_episodes_enabled', true),
                'mejortorrent_sync_episodes_frequency' => $this->settings->get('mejortorrent_sync_episodes_frequency', 'everyFourHours'),
                'mejortorrent_sync_episodes_limit' => max(1, min(15, (int) $this->settings->get('mejortorrent_sync_episodes_limit', '3'))),
                'mejortorrent_sync_episodes_tmdb' => (bool) $this->settings->get('mejortorrent_sync_episodes_tmdb', true),
                'mejortorrent_cron_last_run' => is_array($lastRun) ? $lastRun : null,
            ],
        ]);
    }

    /**
     * Guarda los ajustes del scraper.
     */
    public function saveSettings(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'mejortorrent_base_url' => ['nullable', 'string', 'max:255'],
            'flaresolverr_url' => ['nullable', 'string', 'max:255'],
            'mejortorrent_cf_clearance' => ['nullable', 'string', 'max:2048'],
            'scraper_proxy_mode' => ['nullable', 'in:off,single,rotate,sticky'],
            'scraper_proxy_list' => ['nullable', 'string', 'max:5000'],
            'scraper_request_delay_ms' => ['nullable', 'integer', 'min:0', 'max:60000'],
            'scraper_max_retries' => ['nullable', 'integer', 'min:1', 'max:10'],
            'mejortorrent_cron_enabled' => ['nullable', 'boolean'],
            'mejortorrent_cron_frequency' => ['nullable', 'in:hourly,everyTwoHours,everyFourHours,everySixHours,everyTwelveHours,daily'],
            'mejortorrent_cron_type' => ['nullable', 'in:all,movies,series'],
            'mejortorrent_cron_movies_limit' => ['nullable', 'integer', 'min:0', 'max:50'],
            'mejortorrent_cron_series_limit' => ['nullable', 'integer', 'min:0', 'max:50'],
            'mejortorrent_cron_quality' => ['nullable', 'in:all,hd,4k'],
            'cinecalidad_auto_cross' => ['nullable', 'boolean'],
            'cinecalidad_cron_limit' => ['nullable', 'integer', 'min:0', 'max:20'],
            'mejortorrent_sync_episodes_enabled' => ['nullable', 'boolean'],
            'mejortorrent_sync_episodes_frequency' => ['nullable', 'in:hourly,everyTwoHours,everyFourHours,everySixHours,everyTwelveHours,daily'],
            'mejortorrent_sync_episodes_limit' => ['nullable', 'integer', 'min:1', 'max:15'],
            'mejortorrent_sync_episodes_tmdb' => ['nullable', 'boolean'],
        ]);

        if ($request->has('mejortorrent_base_url')) {
            $this->settings->set('mejortorrent_base_url', trim((string) ($validated['mejortorrent_base_url'] ?? '')));
        }

        if ($request->has('flaresolverr_url')) {
            $this->settings->set('flaresolverr_url', trim((string) ($validated['flaresolverr_url'] ?? '')));
        }

        if ($request->has('mejortorrent_cf_clearance')) {
            $this->settings->set('mejortorrent_cf_clearance', trim((string) ($validated['mejortorrent_cf_clearance'] ?? '')));
        }

        if ($request->has('scraper_proxy_mode')) {
            $this->settings->set('scraper_proxy_mode', (string) ($validated['scraper_proxy_mode'] ?? 'off'));
        }

        if ($request->has('scraper_proxy_list')) {
            $this->settings->set('scraper_proxy_list', trim((string) ($validated['scraper_proxy_list'] ?? '')));
        }

        if ($request->has('scraper_request_delay_ms')) {
            $this->settings->set('scraper_request_delay_ms', (string) max(0, (int) $validated['scraper_request_delay_ms']));
        }

        if ($request->has('scraper_max_retries')) {
            $this->settings->set('scraper_max_retries', (string) max(1, (int) $validated['scraper_max_retries']));
        }

        if ($request->has('mejortorrent_cron_enabled')) {
            $this->settings->set('mejortorrent_cron_enabled', $request->boolean('mejortorrent_cron_enabled') ? '1' : '0');
        }

        if ($request->has('mejortorrent_cron_frequency')) {
            $this->settings->set('mejortorrent_cron_frequency', (string) $validated['mejortorrent_cron_frequency']);
        }

        if ($request->has('mejortorrent_cron_type')) {
            $this->settings->set('mejortorrent_cron_type', (string) $validated['mejortorrent_cron_type']);
        }

        if ($request->has('mejortorrent_cron_movies_limit')) {
            $this->settings->set('mejortorrent_cron_movies_limit', (string) $validated['mejortorrent_cron_movies_limit']);
        }

        if ($request->has('mejortorrent_cron_series_limit')) {
            $this->settings->set('mejortorrent_cron_series_limit', (string) $validated['mejortorrent_cron_series_limit']);
        }

        if ($request->has('mejortorrent_cron_quality')) {
            $this->settings->set('mejortorrent_cron_quality', (string) $validated['mejortorrent_cron_quality']);
        }

        if ($request->has('cinecalidad_auto_cross')) {
            $this->settings->set('cinecalidad_auto_cross', $request->boolean('cinecalidad_auto_cross') ? '1' : '0');
        }

        if ($request->has('cinecalidad_cron_limit')) {
            $this->settings->set('cinecalidad_cron_limit', (string) $validated['cinecalidad_cron_limit']);
        }

        if ($request->has('mejortorrent_sync_episodes_enabled')) {
            $this->settings->set('mejortorrent_sync_episodes_enabled', $request->boolean('mejortorrent_sync_episodes_enabled') ? '1' : '0');
        }

        if ($request->has('mejortorrent_sync_episodes_frequency')) {
            $this->settings->set('mejortorrent_sync_episodes_frequency', (string) $validated['mejortorrent_sync_episodes_frequency']);
        }

        if ($request->has('mejortorrent_sync_episodes_limit')) {
            $this->settings->set('mejortorrent_sync_episodes_limit', (string) max(1, min(15, (int) $validated['mejortorrent_sync_episodes_limit'])));
        }

        if ($request->has('mejortorrent_sync_episodes_tmdb')) {
            $this->settings->set('mejortorrent_sync_episodes_tmdb', $request->boolean('mejortorrent_sync_episodes_tmdb') ? '1' : '0');
        }

        return response()->json([
            'success' => true,
            'message' => 'Ajustes del scraper y piloto automático guardados correctamente.',
        ]);
    }

    /**
     * Prueba la conexión con el portal usando la configuración actual (proxy incluido).
     */
    public function testConnection(MejortorrentClient $client): JsonResponse
    {
        try {
            $result = $client->probe();

            $message = match (true) {
                $result['ok'] => "Conexión correcta ({$result['ms']} ms, {$result['proxy']}).",
                $result['captcha'] => 'El portal pidió un reto de Cloudflare. Configura FlareSolverr o un proxy con mejor reputación.',
                default => 'No se pudo conectar con el portal. Revisa la URL base.',
            };

            return response()->json([
                'success' => $result['ok'],
                'message' => $message,
                'result' => $result,
            ]);
        } catch (\Throwable $e) {
            Log::error("MejortorrentApiController testConnection error: {$e->getMessage()}");

            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Comprueba si la URL de DonTorrent / MejorTorrent corresponde a un título ya importado.
     */
    protected function findExistingByUrl(string $url, string $type, string $quality = 'all'): Movie|Series|null
    {
        return $this->importer->findExistingBySourceUrl($url, $type, $quality);
    }
}
