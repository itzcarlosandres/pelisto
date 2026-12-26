<?php

namespace App\Console\Commands;

use App\Services\Scraper\MejortorrentImporter;
use Illuminate\Console\Command;

class SyncIncompleteSeriesCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'mejortorrent:sync-episodes
                            {--limit=3 : Cantidad máxima de series incompletas a revisar por ejecución}
                            {--force : Ignora el cooldown de 6 horas por serie}';

    /**
     * @var string
     */
    protected $description = 'Busca series con capítulos faltantes o sin torrent y descarga los nuevos episodios disponibles.';

    public function handle(MejortorrentImporter $importer): int
    {
        $limit = max(1, min(15, (int) $this->option('limit')));
        $respectCooldown = ! (bool) $this->option('force');

        $this->components->info("Escaneando hasta {$limit} series con capítulos faltantes...");

        $result = $importer->syncIncompleteSeries($limit, $respectCooldown);

        $this->components->info(
            "Revisión completada: {$result['checked']} serie(s) revisada(s), {$result['updated']} actualizada(s), {$result['added_episodes']} capítulo(s) nuevo(s)."
        );

        return self::SUCCESS;
    }
}
