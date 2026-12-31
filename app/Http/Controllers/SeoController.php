<?php

namespace App\Http\Controllers;

use App\Models\Episode;
use App\Models\Franchise;
use App\Models\Movie;
use App\Models\Season;
use App\Models\Series;
use App\Services\SettingsService;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SeoController extends Controller
{
    /** @var list<string> */
    private const SITEMAP_SECTIONS = ['pages', 'movies', 'series', 'seasons', 'episodes'];

    public function robots(SettingsService $settings): Response
    {
        $text = $settings->indexable()
            ? "User-agent: *\nDisallow: /admin\nDisallow: /buscar\nDisallow: /acceder\nDisallow: /registro\nDisallow: /mi-cuenta\nDisallow: /vincular\nDisallow: /torrents/\nDisallow: /serie/torrent/\nSitemap: ".route('seo.sitemap')."\n"
            : "User-agent: *\nDisallow: /\n";

        return response($text, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemap(SettingsService $settings): StreamedResponse
    {
        return response()->stream(function () use ($settings): void {
            echo '<?xml version="1.0" encoding="UTF-8"?><sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';

            if ($this->sitemapEnabled($settings)) {
                foreach (self::SITEMAP_SECTIONS as $section) {
                    echo '<sitemap><loc>'.htmlspecialchars(route('seo.sitemap.content', ['section' => $section]), ENT_XML1 | ENT_QUOTES, 'UTF-8').'</loc></sitemap>';
                }
            }
            echo '</sitemapindex>';
        }, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function contentSitemap(SettingsService $settings, string $section): StreamedResponse
    {
        abort_unless(in_array($section, self::SITEMAP_SECTIONS, true), 404);

        return response()->stream(function () use ($settings, $section): void {
            echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';

            if ($this->sitemapEnabled($settings)) {
                $emit = function (string $url, ?string $lastModified = null): void {
                    echo '<url><loc>'.htmlspecialchars($url, ENT_XML1 | ENT_QUOTES, 'UTF-8').'</loc>';

                    if ($lastModified !== null) {
                        echo '<lastmod>'.htmlspecialchars($lastModified, ENT_XML1 | ENT_QUOTES, 'UTF-8').'</lastmod>';
                    }

                    echo '</url>';
                };

                match ($section) {
                    'pages' => $this->emitBasePages($emit, $settings),
                    'movies' => $this->emitMovies($emit),
                    'series' => $this->emitSeries($emit),
                    'seasons' => $this->emitSeasons($emit),
                    'episodes' => $this->emitEpisodes($emit),
                };
            }

            echo '</urlset>';
        }, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    /**
     * En producción manda el ajuste de indexación; fuera de producción el
     * sitemap se genera igualmente para poder revisarlo antes de publicar.
     */
    private function sitemapEnabled(SettingsService $settings): bool
    {
        return ! app()->isProduction() || $settings->indexable();
    }

    /** @param callable(string, ?string): void $emit */
    private function emitBasePages(callable $emit, SettingsService $settings): void
    {
        $routes = ['home', 'movies.index', 'series.index', 'documentales.index', 'collections.index', 'membership.index', 'launcher.index'];
        if ((bool) ($settings->site()['welcome_enabled'] ?? false)) {
            $routes[] = 'discover';
        }

        foreach ($routes as $name) {
            $emit(route($name));
        }

        foreach (Franchise::query()->whereHas('movies', fn ($q) => $q->published())->select(['id', 'slug', 'updated_at'])->lazyById(200) as $franchise) {
            $emit(route('collections.show', $franchise->slug), $franchise->updated_at?->toAtomString());
        }
    }

    /** @param callable(string, ?string): void $emit */
    private function emitMovies(callable $emit): void
    {
        foreach (Movie::published()->select(['id', 'slug', 'updated_at'])->lazyById(500) as $movie) {
            $emit(route('movie.show', $movie->slug), $movie->updated_at?->toAtomString());
        }
    }

    /** @param callable(string, ?string): void $emit */
    private function emitSeries(callable $emit): void
    {
        foreach (Series::published()->select(['id', 'slug', 'updated_at'])->lazyById(500) as $series) {
            $emit(route('series.show', $series->slug), $series->updated_at?->toAtomString());
        }
    }

    /** @param callable(string, ?string): void $emit */
    private function emitSeasons(callable $emit): void
    {
        foreach (Season::query()
            ->join('series', 'series.id', '=', 'seasons.series_id')
            ->whereNull('series.deleted_at')
            ->whereIn('series.status', ['published', 'returning', 'ended'])
            ->whereRaw('(select count(*) from seasons s2 where s2.series_id = series.id) > 1')
            ->select(['seasons.id', 'seasons.season_number', 'seasons.updated_at', 'series.slug as series_slug'])
            ->lazyById(500, 'seasons.id') as $season) {
            $emit(route('series.seasons.show', ['series' => $season->series_slug, 'season' => $season->season_number]), $season->updated_at?->toAtomString());
        }
    }

    /** @param callable(string, ?string): void $emit */
    private function emitEpisodes(callable $emit): void
    {
        foreach (Episode::query()
            ->join('seasons', 'seasons.id', '=', 'episodes.season_id')
            ->join('series', 'series.id', '=', 'episodes.series_id')
            ->whereNull('seasons.deleted_at')
            ->whereNull('series.deleted_at')
            ->whereIn('series.status', ['published', 'returning', 'ended'])
            ->select(['episodes.id', 'episodes.episode_number', 'episodes.updated_at', 'seasons.season_number', 'series.slug as series_slug'])
            ->lazyById(500, 'episodes.id') as $episode) {
            $emit(route('series.episodes.show', ['series' => $episode->series_slug, 'season' => $episode->season_number, 'episode' => $episode->episode_number]), $episode->updated_at?->toAtomString());
        }
    }

    public function manifest(SettingsService $settings): Response
    {
        $site = $settings->site();
        $name = trim((string) ($site['name'] ?? 'PelículasTorrent')) ?: 'PelículasTorrent';
        $shortName = trim((string) ($site['brand_text'] ?? $name)) ?: $name;
        $bgColor = trim((string) ($site['theme_bg_color'] ?? '#080b11')) ?: '#080b11';
        $accentColor = trim((string) ($site['theme_accent_color'] ?? '#6366f1')) ?: '#6366f1';

        $customIcon = ! empty($site['pwa_icon']) ? $site['pwa_icon'] : ($site['favicon'] ?? null);
        $useCustomIcon = false;
        $customSize = '512x512';

        if ($customIcon) {
            $localPath = storage_path('app/public/'.ltrim((string) $customIcon, '/'));
            if (is_file($localPath)) {
                $info = @getimagesize($localPath);
                if (is_array($info) && $info[0] >= 192 && $info[0] === $info[1]) {
                    $useCustomIcon = true;
                    $customSize = $info[0].'x'.$info[1];
                }
            } else {
                $useCustomIcon = true;
            }
        }

        $icons = $useCustomIcon
            ? [
                [
                    'src' => asset('storage/'.$customIcon),
                    'sizes' => $customSize === '512x512' ? '192x192' : $customSize,
                    'type' => 'image/png',
                    'purpose' => 'any',
                ],
                [
                    'src' => asset('storage/'.$customIcon),
                    'sizes' => $customSize,
                    'type' => 'image/png',
                    'purpose' => 'any',
                ],
            ]
            : [
                [
                    'src' => asset('images/pwa-icon-192.png'),
                    'sizes' => '192x192',
                    'type' => 'image/png',
                    'purpose' => 'any',
                ],
                [
                    'src' => asset('images/pwa-icon-512.png'),
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'any',
                ],
            ];

        $baseScope = rtrim(parse_url(url('/'), PHP_URL_PATH) ?: '', '/').'/';

        $payload = [
            'name' => $name,
            'short_name' => mb_substr($shortName, 0, 16),
            'description' => (string) ($site['tagline'] ?? ''),
            'start_url' => $baseScope,
            'scope' => $baseScope,
            'display' => 'standalone',
            'background_color' => $bgColor,
            'theme_color' => $accentColor,
            'lang' => 'es',
            'icons' => $icons,
        ];

        return response(
            json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
            200,
            ['Content-Type' => 'application/manifest+json; charset=UTF-8']
        );
    }
}
