<?php

namespace App\Console\Commands;

use App\Services\TelegramPublisherService;
use Illuminate\Console\Command;

class PublishTelegramCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'telegram:publish {--force : Ignora si el piloto automático está pausado o el límite diario}';

    /**
     * @var string
     */
    protected $description = 'Publica en el canal de Telegram la siguiente película o serie pendiente.';

    public function handle(TelegramPublisherService $telegram): int
    {
        $force = (bool) $this->option('force');
        $result = $telegram->dispatchNext($force, $force);

        if ($result['dispatched']) {
            $this->info($result['message']);

            return self::SUCCESS;
        }

        $this->line($result['message']);

        return self::SUCCESS;
    }
}
