<?php

namespace App\Filament\Pages;

use App\Models\Movie;
use App\Models\Series;
use App\Models\Torrent;
use App\Services\SettingsService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;

class MejortorrentScraper extends Page
{
    protected string $view = 'filament.pages.mejortorrent-scraper';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowDownTray;

    protected static ?string $navigationLabel = 'Scraper';

    protected static string|\UnitEnum|null $navigationGroup = 'Herramientas';

    protected static ?int $navigationSort = 4;

    protected static ?string $title = 'Scraper';

    protected Width|string|null $maxContentWidth = Width::Full;

    public int $totalMovies = 0;

    public int $totalSeries = 0;

    public int $totalTorrents = 0;

    public string $baseUrl = '';

    public string $flareUrl = '';

    public string $cfClearance = '';

    public string $proxyMode = 'off';

    public string $proxyList = '';

    public int $requestDelayMs = 2500;

    public int $maxRetries = 3;

    public bool $cronEnabled = false;

    public string $cronFrequency = 'everyTwoHours';

    public string $cronType = 'all';

    public int $cronMoviesLimit = 3;

    public int $cronSeriesLimit = 3;

    public string $cronQuality = 'all';

    public bool $cinecalidadAutoCross = true;

    public int $cinecalidadCronLimit = 0;

    public bool $syncEpisodesEnabled = true;

    public string $syncEpisodesFrequency = 'everyFourHours';

    public int $syncEpisodesLimit = 3;

    public bool $syncEpisodesTmdb = true;

    /** @var array<string, mixed>|null */
    public ?array $cronLastRun = null;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->is_admin;
    }

    public function mount(SettingsService $settings): void
    {
        abort_unless(static::canAccess(), 403);

        $this->totalMovies = Movie::count();
        $this->totalSeries = Series::count();
        $this->totalTorrents = Torrent::count();

        $this->baseUrl = $settings->get('mejortorrent_base_url', 'https://dontorrent.tips');
        $this->flareUrl = $settings->get('flaresolverr_url', '');
        $this->cfClearance = $settings->get('mejortorrent_cf_clearance', '');
        $this->proxyMode = (string) $settings->get('scraper_proxy_mode', 'off');
        $this->proxyList = (string) $settings->get('scraper_proxy_list', '');
        $this->requestDelayMs = max(0, (int) $settings->get('scraper_request_delay_ms', 2500));
        $this->maxRetries = max(1, (int) $settings->get('scraper_max_retries', 3));
        $this->cronEnabled = (bool) $settings->get('mejortorrent_cron_enabled', false);
        $this->cronFrequency = (string) $settings->get('mejortorrent_cron_frequency', 'everyTwoHours');
        $this->cronType = (string) $settings->get('mejortorrent_cron_type', 'all');
        $this->cronMoviesLimit = max(0, min(50, (int) $settings->get('mejortorrent_cron_movies_limit', '3')));
        $this->cronSeriesLimit = max(0, min(50, (int) $settings->get('mejortorrent_cron_series_limit', '3')));
        $this->cronQuality = (string) $settings->get('mejortorrent_cron_quality', 'all');
        $this->cinecalidadAutoCross = (bool) $settings->get('cinecalidad_auto_cross', true);
        $this->cinecalidadCronLimit = max(0, min(20, (int) $settings->get('cinecalidad_cron_limit', '0')));
        $this->syncEpisodesEnabled = (bool) $settings->get('mejortorrent_sync_episodes_enabled', true);
        $this->syncEpisodesFrequency = (string) $settings->get('mejortorrent_sync_episodes_frequency', 'everyFourHours');
        $this->syncEpisodesLimit = max(1, min(15, (int) $settings->get('mejortorrent_sync_episodes_limit', '3')));
        $this->syncEpisodesTmdb = (bool) $settings->get('mejortorrent_sync_episodes_tmdb', true);
        $lastRun = json_decode((string) $settings->get('mejortorrent_cron_last_run', ''), true);
        $this->cronLastRun = is_array($lastRun) ? $lastRun : null;
    }

    public function getSubheading(): ?string
    {
        return null;
    }
}
