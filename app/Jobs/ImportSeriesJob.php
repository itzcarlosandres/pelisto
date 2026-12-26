<?php

namespace App\Jobs;

use App\Services\Scraper\ImportTracker;
use App\Services\Scraper\MejortorrentImporter;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class ImportSeriesJob implements ShouldQueue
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
            $series = $importer->importSeriesByUrl($this->url, $this->downloadImages);
        } catch (Throwable $e) {
            $tracker->failed($this->trackingId, $e->getMessage());
            Log::error("ImportSeriesJob: fallo importando {$this->url}: {$e->getMessage()}");

            throw $e;
        }

        if (! $series) {
            $tracker->failed($this->trackingId, $importer->getLastError() ?? 'No se pudo importar la serie. Verifica que la URL sea accesible.');

            return;
        }

        $addedEpisodes = $importer->getLastAddedEpisodes();
        $completionMessage = $addedEpisodes > 0
            ? "Serie «{$series->title}» actualizada (+{$addedEpisodes} capítulo(s) nuevo(s))."
            : "Serie «{$series->title}» revisada (sin capítulos nuevos pendientes).";

        $tracker->completed($this->trackingId, $completionMessage, [
            'id' => $series->id,
            'title' => $series->title,
            'slug' => $series->slug,
            'url' => url('/serie/'.$series->slug),
            'episodes_count' => $series->number_of_episodes,
            'added_episodes' => $addedEpisodes,
        ]);
    }

    public function failed(?Throwable $exception): void
    {
        app(ImportTracker::class)->failed($this->trackingId, $exception?->getMessage() ?? 'La importación falló.');
    }
}
