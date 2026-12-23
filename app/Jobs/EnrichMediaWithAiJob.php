<?php

namespace App\Jobs;

use App\Models\Movie;
use App\Models\Series;
use App\Services\DeepSeekService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class EnrichMediaWithAiJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    /** @var list<int> */
    public array $backoff = [30, 90];

    public function __construct(
        public string $mediaType,
        public int $mediaId,
        public bool $force = false,
    ) {
        $this->onQueue('ai');
    }

    public function handle(DeepSeekService $deepSeek): void
    {
        if (! $this->force && ! $deepSeek->shouldAutoEnrich()) {
            return;
        }

        $media = $this->mediaType === 'series'
            ? Series::query()->find($this->mediaId)
            : Movie::query()->find($this->mediaId);

        if (! $media) {
            return;
        }

        $deepSeek->enrich($media, $this->force);
    }
}
