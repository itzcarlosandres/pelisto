<?php

namespace App\Providers;

use App\Jobs\NotifyNetworkSatellitesJob;
use App\Jobs\PublishToTelegramJob;
use App\Models\Comment;
use App\Models\Episode;
use App\Models\Genre;
use App\Models\Language;
use App\Models\Movie;
use App\Models\NetworkSite;
use App\Models\Quality;
use App\Models\Season;
use App\Models\Series;
use App\Models\User;
use App\Services\MembershipSettingsService;
use App\Services\Network\SatelliteSyncService;
use App\Services\SeoService;
use App\Services\SettingsService;
use App\Services\TelegramPublisherService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (app()->isProduction() || request()->isSecure()) {
            URL::forceScheme('https');
        }

        app(MembershipSettingsService::class)->applyToConfig();
        Relation::morphMap(['movie' => Movie::class, 'series' => Series::class]);
        Gate::define('direct_downloads', fn (?User $user = null): bool => ! (bool) config('membership.require_membership', true) || ($user !== null && $user->hasMembershipBenefit('direct_downloads')));
        Gate::define('torrent_downloads', fn (?User $user = null): bool => ! (bool) config('membership.require_membership', true) || ($user !== null && $user->hasMembershipBenefit('torrent_downloads')));
        Gate::define('online_videos', fn (?User $user = null): bool => ! (bool) config('membership.require_membership', true) || ($user !== null && $user->hasMembershipBenefit('online_videos')));
        foreach (['account-login' => 5, 'account-register' => 3, 'account-reset' => 3, 'account-search' => 30, 'public-search' => 60, 'account-save' => 60, 'account-comment' => 5, 'account-rating' => 20, 'account-request' => 5, 'account-membership' => 5, 'torrent-track' => 30, 'torrent-report' => 5, 'admin-scraper' => 300, 'installer' => 10] as $name => $attempts) {
            RateLimiter::for($name, fn (Request $request) => Limit::perMinute($attempts)->by(($request->user()?->id ?? $request->ip()).'|'.$name));
        }

        Genre::saved(fn () => Cache::forget('catalog.nav_genres'));
        Genre::deleted(fn () => Cache::forget('catalog.nav_genres'));

        $dispatchInstantTelegram = static function (Movie|Series $model): void {
            if ($model->status !== 'published' || $model->telegram_sent_at !== null) {
                return;
            }

            if (! ($model->wasRecentlyCreated || $model->wasChanged('status'))) {
                return;
            }

            if (! app(TelegramPublisherService::class)->isAutopilotEnabled()) {
                return;
            }

            PublishToTelegramJob::dispatch($model::class, (int) $model->id)
                ->delay(now()->addSeconds(20));
        };

        Movie::saved($dispatchInstantTelegram);
        Series::saved($dispatchInstantTelegram);
        Quality::saved(function (): void {
            Cache::forget('catalog.nav_qualities');
            Cache::forget('catalog.quality_priorities');
            Cache::forget('catalog.quality_colors');
        });
        Quality::deleted(function (): void {
            Cache::forget('catalog.nav_qualities');
            Cache::forget('catalog.quality_priorities');
            Cache::forget('catalog.quality_colors');
        });
        Language::saved(function (): void {
            Cache::forget('catalog.languages');
            Cache::forget('catalog.languages_data');
        });

        NetworkSite::saved(fn () => Cache::forget('network:has-active-satellites'));
        NetworkSite::deleted(fn () => Cache::forget('network:has-active-satellites'));

        $scheduleNetworkWebhook = function (Movie|Series $media): void {
            if ($media->status !== 'published') {
                return;
            }
            if (app(SatelliteSyncService::class)->isEnabled()) {
                return;
            }
            $hasSatellites = Cache::remember('network:has-active-satellites', 60, fn (): bool => NetworkSite::active()->exists());
            if (! $hasSatellites) {
                return;
            }
            if (Cache::add('network:webhook-pending', true, 10)) {
                NotifyNetworkSatellitesJob::dispatch()->delay(now()->addSeconds(10));
            }
        };

        Movie::saved($scheduleNetworkWebhook);
        Series::saved($scheduleNetworkWebhook);
        Language::deleted(function (): void {
            Cache::forget('catalog.languages');
            Cache::forget('catalog.languages_data');
        });
        $this->app->scoped('account.saved-keys', fn () => auth()->check() ? auth()->user()->savedTitles()->get(['media_type', 'media_id'])->map(fn ($entry) => $entry->media_type.':'.$entry->media_id)->all() : []);
        View::composer('partials.comments', function ($view): void {
            $data = $view->getData();
            $view->with('publicComments', Comment::query()->where('media_type', $data['type'])->where('media_id', $data['item']->id)->where('status', 'approved')->with('user:id,name,membership_tier,membership_expires_at')->latest()->paginate(10, ['*'], 'comments_page'));
        });
        View::composer(['home', 'welcome', 'layouts.app', 'movies.*', 'series.*', 'downloads.*', 'account.*', 'partials.catalog'], function ($view): void {
            $view->with('site', app(SettingsService::class)->site());
        });
        View::composer(['home', 'movies.*', 'series.*', 'downloads.*', 'account.list', 'account.recommendations'], function ($view): void {
            $languagesData = Cache::remember('catalog.languages_data', 300, fn (): array => Language::orderBy('sort_order')->orderBy('name')->get()->map(fn (Language $language): array => $language->getAttributes())->all());
            $languages = Language::hydrate($languagesData);
            $priorities = Cache::remember('catalog.quality_priorities', 300, fn (): array => Quality::orderBy('sort_order')->orderBy('id')->pluck('sort_order', 'name')->map(fn (int $priority): int => $priority)->all());
            $qualityColors = Cache::remember('catalog.quality_colors', 300, fn (): array => Quality::pluck('badge_color', 'name')->filter()->all());
            $hotIds = Cache::remember('catalog.hot_ids', 300, function (): array {
                $hotMovieIds = Movie::published()
                    ->leftJoin('torrents', function ($join): void {
                        $join->on('torrents.movie_id', '=', 'movies.id')->whereNull('torrents.deleted_at');
                    })
                    ->selectRaw('movies.id, (COALESCE(movies.views_count, 0) + COALESCE(SUM(torrents.downloads_count), 0) * 3) as hot_score')
                    ->groupBy('movies.id', 'movies.views_count')
                    ->havingRaw('(COALESCE(movies.views_count, 0) + COALESCE(SUM(torrents.downloads_count), 0) * 3) > 0')
                    ->orderByDesc('hot_score')
                    ->limit(10)
                    ->pluck('movies.id')
                    ->map(fn ($id): int => (int) $id)
                    ->all();

                $hotSeriesIds = Series::published()
                    ->leftJoin('torrents', function ($join): void {
                        $join->on('torrents.series_id', '=', 'series.id')->whereNull('torrents.deleted_at');
                    })
                    ->selectRaw('series.id, (COALESCE(series.views_count, 0) + COALESCE(SUM(torrents.downloads_count), 0) * 3) as hot_score')
                    ->groupBy('series.id', 'series.views_count')
                    ->havingRaw('(COALESCE(series.views_count, 0) + COALESCE(SUM(torrents.downloads_count), 0) * 3) > 0')
                    ->orderByDesc('hot_score')
                    ->limit(10)
                    ->pluck('series.id')
                    ->map(fn ($id): int => (int) $id)
                    ->all();

                return ['movies' => $hotMovieIds, 'series' => $hotSeriesIds];
            });

            $view->with([
                'cardLanguages' => $languages->keyBy('code'),
                'catalogLanguages' => $languages->where('is_active', true)->values(),
                'cardQualityPriorities' => $priorities,
                'cardQualityColors' => $qualityColors,
                'hotMovieIds' => $hotIds['movies'],
                'hotSeriesIds' => $hotIds['series'],
            ]);
        });
        View::composer('layouts.app', function ($view): void {
            $data = $view->getData();
            $item = request()->routeIs('downloads.*') ? ($data['item'] ?? null) : null;
            $resource = $data['movie'] ?? $data['episode'] ?? $data['season'] ?? $data['series'] ?? $item;
            $resource = $resource instanceof Movie || $resource instanceof Series || $resource instanceof Season || $resource instanceof Episode ? $resource : null;

            $view->with('seo', app(SeoService::class)->metadata($resource));
        });
        View::composer(['layouts.app', 'home', 'welcome'], function ($view) {
            $navGenres = Cache::remember('catalog.nav_genres', 300, fn (): array => Genre::orderBy('name')->get(['name', 'slug'])->map(fn (Genre $genre): array => ['name' => $genre->name, 'slug' => $genre->slug])->all());
            $navQualities = Cache::remember('catalog.nav_qualities', 300, fn (): array => Quality::where('is_active', true)->orderBy('sort_order')->get(['name', 'resolution'])->map(fn (Quality $quality): array => ['name' => $quality->name, 'resolution' => $quality->resolution])->all());
            $navYears = Cache::remember('catalog.nav_years', 300, function (): array {
                $movieYears = Movie::published()->whereNotNull('release_year')->distinct()->pluck('release_year')->all();
                $seriesYears = Series::published()->whereNotNull('first_air_year')->distinct()->pluck('first_air_year')->all();
                $years = array_values(array_unique(array_map('intval', array_merge($movieYears, $seriesYears))));
                rsort($years);

                return array_slice(array_map(fn (int $year): array => ['name' => (string) $year, 'slug' => (string) $year], $years), 0, 24);
            });

            $view->with([
                'navGenres' => collect($navGenres)->map(fn (array $genre): object => (object) $genre),
                'navQualities' => collect($navQualities)->map(fn (array $quality): object => (object) $quality),
                'navYears' => collect($navYears)->map(fn (array $year): object => (object) $year),
            ]);
        });
    }
}
