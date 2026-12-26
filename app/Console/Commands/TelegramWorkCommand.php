<?php

namespace App\Console\Commands;

use App\Services\SettingsService;
use App\Services\TelegramPublisherService;
use Illuminate\Console\Command;
use Throwable;

class TelegramWorkCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'telegram:work {--sleep=60 : Segundos de espera entre cada verificación}';

    /**
     * @var string
     */
    protected $description = 'Worker ligero en segundo plano que publica 1 título en Telegram por minuto sin reiniciar PHP.';

    private bool $shouldStop = false;

    public function handle(TelegramPublisherService $telegram, SettingsService $settings): int
    {
        $sleepSeconds = max(15, (int) $this->option('sleep'));

        if (function_exists('pcntl_async_signals')) {
            pcntl_async_signals(true);
            pcntl_signal(SIGTERM, fn () => $this->shouldStop = true);
            pcntl_signal(SIGINT, fn () => $this->shouldStop = true);
        }

        $this->info("Worker de Telegram iniciado (intervalo: {$sleepSeconds}s)...");

        while (! $this->shouldStop) {
            try {
                $settings->clearMemoryCache();
                $result = $telegram->dispatchNext(false, false);

                if ($result['dispatched']) {
                    $this->info('['.now()->format('H:i:s').'] '.$result['message']);
                } else {
                    $this->line('['.now()->format('H:i:s').'] '.$result['message']);
                }
            } catch (Throwable $e) {
                $this->error('['.now()->format('H:i:s').'] Error: '.$e->getMessage());
            }

            for ($i = 0; $i < $sleepSeconds && ! $this->shouldStop; $i++) {
                sleep(1);
            }
        }

        $this->info('Worker de Telegram detenido.');

        return self::SUCCESS;
    }
}
