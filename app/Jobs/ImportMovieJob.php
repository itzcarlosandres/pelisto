<?php

namespace App\Jobs;

use App\Services\Scraper\ImportTracker;
use App\Services\Scraper\MejortorrentImporter;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class ImportMovieJob implements ShouldQueue
{
    use Queueable;

    /**
     * Segundos máximos de ejecución (debe ser menor que queue.connections.*.retry_after).
     */
    public int $timeout = 1800;

    /**
     * Una importación parcial no se repite: podría duplicar títulos.
     */
    public int $tries = 1;

    public function __construct(
        public string $url,
        public string $trackingId,
        public bool $downloadImages = true,
    ) {}

    public function handle(MejortorrentImporter $importer, ImportTracker $tracker): void
    {
        $tracker->running($this->trackingId);

        try {
            $movie = $importer->importMovieByUrl($this->url, $this->downloadImages);
        } catch (Throwable $e) {
            $tracker->failed($this->trackingId, $e->getMessage());
            Log::error("ImportMovieJob: fallo importando {$this->url}: {$e->getMessage()}");

            throw $e;
        }

        if (! $movie) {
            $tracker->failed($this->trackingId, $importer->getLastError() ?? 'No se pudo importar la película. Verifica que la URL sea accesible.');

            return;
        }

        $tracker->completed($this->trackingId, "Película «{$movie->title}» importada correctamente.", [
            'id' => $movie->id,
            'title' => $movie->title,
            'slug' => $movie->slug,
            'url' => url('/pelicula/'.$movie->slug),
            'torrents_count' => $movie->torrents()->count(),
        ]);
    }

    public function failed(?Throwable $exception): void
    {
        app(ImportTracker::class)->failed($this->trackingId, $exception?->getMessage() ?? 'La importación falló.');
    }
}
