<?php

namespace App\Jobs;

use App\Services\Scraper\CinecalidadImporter;
use App\Services\Scraper\ImportTracker;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class ImportCinecalidadMovieJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 600;

    public int $tries = 1;

    public function __construct(
        public string $url,
        public string $trackingId,
        public bool $downloadImages = true,
    ) {}

    public function handle(CinecalidadImporter $importer, ImportTracker $tracker): void
    {
        $tracker->running($this->trackingId);

        try {
            $movie = $importer->importMovieByUrl($this->url, $this->downloadImages);
        } catch (Throwable $e) {
            $tracker->failed($this->trackingId, $e->getMessage());
            Log::error("ImportCinecalidadMovieJob: fallo importando {$this->url}: {$e->getMessage()}");

            throw $e;
        }

        if (! $movie) {
            $tracker->failed($this->trackingId, $importer->getLastError() ?? 'No se pudo importar la película desde Cinecalidad.');

            return;
        }

        $tracker->completed($this->trackingId, "Película «{$movie->title}» importada/actualizada con enlaces Latino.", [
            'id' => $movie->id,
            'title' => $movie->title,
            'slug' => $movie->slug,
            'url' => url('/pelicula/'.$movie->slug),
            'torrents_count' => $movie->torrents()->count(),
        ]);
    }

    public function failed(?Throwable $exception): void
    {
        app(ImportTracker::class)->failed($this->trackingId, $exception?->getMessage() ?? 'La importación desde Cinecalidad falló.');
    }
}
