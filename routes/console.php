<?php

use App\Console\Commands\ExpireMemberships;
use App\Console\Commands\MejortorrentScrapeCommand;
use App\Console\Commands\NetworkSyncCommand;
use App\Console\Commands\PruneTitleVisits;
use App\Console\Commands\PublishTelegramCommand;
use App\Console\Commands\ScrapeTorrentStats;
use App\Console\Commands\SyncIncompleteSeriesCommand;
use App\Services\Network\SatelliteSyncService;
use App\Services\SettingsService;
use App\Services\TelegramPublisherService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command(ScrapeTorrentStats::class, ['--limit=30'])
    ->everySixHours()
    ->withoutOverlapping(55)
    ->runInBackground();
Schedule::command(PruneTitleVisits::class)->daily();
Schedule::command(ExpireMemberships::class)->daily();
$scraperCron = '0 */2 * * *';
try {
    $frequency = app(SettingsService::class)->get('mejortorrent_cron_frequency', 'everyTwoHours');
    $scraperCron = match ($frequency) {
        'hourly' => '0 * * * *',
        'everyFourHours' => '0 */4 * * *',
        'everySixHours' => '0 */6 * * *',
        'everyTwelveHours' => '0 */12 * * *',
        'daily' => '0 4 * * *',
        default => '0 */2 * * *',
    };
} catch (Throwable) {
    // Usar frecuencia predeterminada si aún no existe la base de datos.
}

Schedule::command(MejortorrentScrapeCommand::class, ['--from-settings'])
    ->cron($scraperCron)
    ->withoutOverlapping(30)
    ->runInBackground()
    ->when(fn () => (bool) app(SettingsService::class)->get('mejortorrent_cron_enabled', false));

$episodesCron = '0 */4 * * *';
try {
    $epFreq = app(SettingsService::class)->get('mejortorrent_sync_episodes_frequency', 'everyFourHours');
    $episodesCron = match ($epFreq) {
        'hourly' => '0 * * * *',
        'everyTwoHours' => '0 */2 * * *',
        'everyFourHours' => '0 */4 * * *',
        'everySixHours' => '0 */6 * * *',
        'everyTwelveHours' => '0 */12 * * *',
        'daily' => '0 4 * * *',
        default => '0 */4 * * *',
    };
} catch (Throwable) {
    // Usar frecuencia predeterminada si aún no existe la base de datos.
}

Schedule::command(SyncIncompleteSeriesCommand::class)
    ->cron($episodesCron)
    ->withoutOverlapping(20)
    ->runInBackground()
    ->when(fn () => (bool) app(SettingsService::class)->get('mejortorrent_cron_enabled', false)
        && (bool) app(SettingsService::class)->get('mejortorrent_sync_episodes_enabled', true));

Schedule::command(PublishTelegramCommand::class)
    ->everyFiveMinutes()
    ->withoutOverlapping(5)
    ->when(fn () => app(TelegramPublisherService::class)->isAutopilotEnabled());

Schedule::command(NetworkSyncCommand::class)
    ->everyFiveMinutes()
    ->withoutOverlapping(10)
    ->when(fn () => app(SatelliteSyncService::class)->isEnabled());

// Register commands
if (! isset($GLOBALS['commands_registered'])) {
    // Commands are auto-discovered in Laravel 11+ from app/Console/Commands
}
