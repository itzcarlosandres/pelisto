<?php

namespace App\Jobs;

use App\Services\Scraper\ImportTracker;
use App\Services\Scraper\MejortorrentImporter;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class SyncMoviesJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 1800;

    public int $tries = 1;

    public function __construct(
        public int $limit,
        public string $quality,
        public string $trackingId,
    ) {}

    public function handle(MejortorrentImporter $importer, ImportTracker $tracker): void
    {
        $tracker->running($this->trackingId);

        try {
            $result = $importer->syncLatestMovies($this->limit, $this->quality);
        } catch (Throwable $e) {
            $tracker->failed($this->trackingId, $e->getMessage());
            Log::error("SyncMoviesJob: fallo sincronizando películas: {$e->getMessage()}");

            throw $e;
        }

        $tracker->completed($this->trackingId, "Sincronización completada: {$result['imported']} películas nuevas importadas.", [
            'imported' => $result['imported'],
        ]);
    }

    public function failed(?Throwable $exception): void
    {
        app(ImportTracker::class)->failed($this->trackingId, $exception?->getMessage() ?? 'La sincronización falló.');
    }
}
