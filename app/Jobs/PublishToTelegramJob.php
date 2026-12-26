<?php

namespace App\Jobs;

use App\Models\Movie;
use App\Models\Series;
use App\Services\TelegramPublisherService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class PublishToTelegramJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 45;

    public int $tries = 3;

    /**
     * @param  class-string<Movie|Series>  $modelClass
     */
    public function __construct(
        public string $modelClass,
        public int $modelId,
    ) {}

    public function handle(TelegramPublisherService $telegram): void
    {
        if (! in_array($this->modelClass, [Movie::class, Series::class], true)) {
            return;
        }

        /** @var Movie|Series|null $item */
        $item = ($this->modelClass)::with(['genres', 'torrents'])->find($this->modelId);
        if (! $item || $item->status !== 'published' || $item->telegram_sent_at !== null) {
            return;
        }

        $result = $telegram->dispatchItem($item);

        if (! $result['dispatched'] && ! empty($result['retry'])) {
            $this->release(15);
        }
    }
}
