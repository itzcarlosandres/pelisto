<?php

namespace App\Services;

use App\Models\Movie;
use App\Models\Series;
use App\Models\Torrent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

class HotTitleService
{
    public const MIN_DOWNLOADS = 20;

    public const MIN_VIEWS = 100;

    public const DURATION_HOURS = 48;

    public const CACHE_KEY = 'catalog.hot_ids';

    /** @return array{movies: list<int>, series: list<int>} */
    public function activeIds(): array
    {
        return Cache::remember(self::CACHE_KEY, 300, function (): array {
            $this->promoteEligible(Movie::published(), 'movie_id');
            $this->promoteEligible(Series::published(), 'series_id');

            $now = now();

            return [
                'movies' => Movie::published()
                    ->where('hot_until', '>', $now)
                    ->pluck('id')
                    ->map(fn ($id): int => (int) $id)
                    ->all(),
                'series' => Series::published()
                    ->where('hot_until', '>', $now)
                    ->pluck('id')
                    ->map(fn ($id): int => (int) $id)
                    ->all(),
            ];
        });
    }

    public function evaluateMedia(Movie|Series $media): void
    {
        if ($media->hot_until !== null) {
            return;
        }

        $views = (int) ($media->views_count ?? 0);
        if ($views >= self::MIN_VIEWS || $this->totalDownloads($media) >= self::MIN_DOWNLOADS) {
            $media->hot_until = now()->addHours(self::DURATION_HOURS);
            $media->saveQuietly();
            Cache::forget(self::CACHE_KEY);
        }
    }

    public function evaluateTorrent(Torrent $torrent): void
    {
        $media = $torrent->movie ?? $torrent->series;
        if ($media instanceof Movie || $media instanceof Series) {
            $this->evaluateMedia($media);
        }
    }

    private function totalDownloads(Movie|Series $media): int
    {
        return (int) $media->torrents()->sum('downloads_count');
    }

    /**
     * Activa automáticamente la etiqueta HOT por 48 horas en títulos que ya alcanzaron
     * el umbral de vistas o descargas y aún no han tenido su ventana HOT.
     *
     * @param  Builder<Movie>|Builder<Series>  $query
     */
    private function promoteEligible(Builder $query, string $foreignKey): void
    {
        $table = $query->getModel()->getTable();
        $until = now()->addHours(self::DURATION_HOURS);

        $eligibleIds = (clone $query)
            ->whereNull("{$table}.hot_until")
            ->where(function (Builder $sub) use ($table, $foreignKey): void {
                $sub->where("{$table}.views_count", '>=', self::MIN_VIEWS)
                    ->orWhereRaw(
                        "(SELECT COALESCE(SUM(t.downloads_count), 0) FROM torrents t WHERE t.{$foreignKey} = {$table}.id AND t.deleted_at IS NULL) >= ?",
                        [self::MIN_DOWNLOADS]
                    );
            })
            ->pluck("{$table}.id");

        if ($eligibleIds->isNotEmpty()) {
            $query->getModel()->newQuery()
                ->whereIn('id', $eligibleIds)
                ->update(['hot_until' => $until]);
        }
    }
}
