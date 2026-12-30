<?php

namespace App\Console\Commands;

use App\Services\FranchiseSyncService;
use Illuminate\Console\Command;

class SyncFranchisesCommand extends Command
{
    protected $signature = 'franchises:sync
        {--force : Re-evaluar películas que ya tienen una colección asignada}
        {--limit=0 : Máximo de películas a procesar (0 = sin límite)}';

    protected $description = 'Detecta y crea colecciones/sagas automáticamente desde TMDB para películas existentes';

    public function handle(FranchiseSyncService $sync): int
    {
        $force = (bool) $this->option('force');
        $limit = max(0, (int) $this->option('limit'));

        $this->info('Sincronizando colecciones desde TMDB...');

        $stats = $sync->syncAllMissing(
            force: $force,
            limit: $limit,
            onProgress: function ($movie, $franchise, int $count): void {
                if ($franchise !== null) {
                    $this->line(" [{$count}] {$movie->title} -> {$franchise->name}");
                }
            }
        );

        $this->newLine();
        $this->info(sprintf(
            'Listo: %d películas revisadas, %d vinculadas a saga, %d colecciones nuevas creadas.',
            $stats['processed'],
            $stats['linked'],
            $stats['collections_created']
        ));

        return self::SUCCESS;
    }
}
