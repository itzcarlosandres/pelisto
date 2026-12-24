<?php

namespace App\Jobs;

use App\Services\Network\SatelliteSyncService;
use App\Services\SettingsService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SyncNetworkBatchJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 300;

    public int $tries = 2;

    public function __construct(
        public int $page = 1,
        public int $batchSize = 15,
        public string $since = '',
        public string $startedAt = '',
    ) {}

    public function handle(SatelliteSyncService $sync, SettingsService $settings): void
    {
        if (! $sync->isEnabled()) {
            $settings->set('satellite_batch_running', '0');

            return;
        }

        $startedAt = $this->startedAt !== '' ? $this->startedAt : now()->toIso8601String();
        $settings->set('satellite_batch_running', '1');

        $result = $sync->syncBatch($this->page, $this->batchSize, $this->since);

        if (! $result['ok']) {
            $settings->set('satellite_batch_running', '0');

            return;
        }

        if ($result['has_more'] && $this->page < 500) {
            self::dispatch($this->page + 1, $this->batchSize, $this->since, $startedAt)
                ->delay(now()->addSeconds(10));

            return;
        }

        $settings->setMany([
            'satellite_batch_running' => '0',
            'satellite_last_synced_at' => (string) ($result['server_time'] ?: $startedAt),
        ]);
    }
}
