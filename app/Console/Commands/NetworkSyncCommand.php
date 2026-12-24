<?php

namespace App\Console\Commands;

use App\Services\Network\SatelliteSyncService;
use Illuminate\Console\Command;

class NetworkSyncCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'network:sync {--full : Sincroniza todo el catálogo desde cero}';

    /**
     * @var string
     */
    protected $description = 'Sincroniza películas, series, torrents y enlaces desde la Web Madre (Modo Satélite).';

    public function handle(SatelliteSyncService $sync): int
    {
        if (! $sync->isEnabled()) {
            $this->line('Modo Satélite desactivado.');

            return self::SUCCESS;
        }

        $result = $sync->sync(full: (bool) $this->option('full'));

        if ($result['ok']) {
            $this->info($result['message']);

            return self::SUCCESS;
        }

        $this->error($result['message']);

        return self::FAILURE;
    }
}
