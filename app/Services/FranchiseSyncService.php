<?php

namespace App\Services;

use App\Models\Franchise;
use App\Models\Movie;
use Illuminate\Support\Str;

class FranchiseSyncService
{
    public function __construct(protected TmdbService $tmdb) {}

    /**
     * Detecta la colección TMDB de una película, crea o actualiza su Franchise
     * y vincula el campo franchise_id automáticamente.
     *
     * @param  array<string, mixed>|null  $tmdbDetails
     */
    public function syncForMovie(Movie $movie, ?array $tmdbDetails = null): ?Franchise
    {
        if ($tmdbDetails === null) {
            if (! $movie->tmdb_id || ! $this->tmdb->hasApiKey()) {
                return null;
            }

            $tmdbDetails = $this->tmdb->getMovieDetails((int) $movie->tmdb_id);
        }

        $collection = $tmdbDetails['belongs_to_collection'] ?? null;
        $collectionId = is_array($collection) ? (int) ($collection['id'] ?? 0) : 0;

        if ($collectionId <= 0) {
            return null;
        }

        $franchise = Franchise::query()->where('tmdb_id', $collectionId)->first();

        $needsMetadata = ! $franchise
            || empty($franchise->overview)
            || empty($franchise->poster_path)
            || empty($franchise->backdrop_path);

        $collectionDetails = [];
        if ($needsMetadata && $this->tmdb->hasApiKey()) {
            $collectionDetails = $this->tmdb->getCollectionDetails($collectionId);
        }

        $name = trim((string) ($collectionDetails['name'] ?? $collection['name'] ?? ''));
        if ($name === '') {
            return null;
        }

        $imageSource = [
            'poster_path' => $collectionDetails['poster_path'] ?? $collection['poster_path'] ?? null,
            'backdrop_path' => $collectionDetails['backdrop_path'] ?? $collection['backdrop_path'] ?? null,
        ];

        if (! $franchise) {
            $images = $this->tmdb->downloadCollectionImages($imageSource);

            $franchise = Franchise::query()->create([
                'tmdb_id' => $collectionId,
                'name' => $name,
                'slug' => $this->uniqueSlug($name),
                'overview' => $collectionDetails['overview'] ?? null,
                'poster_path' => $images['poster_path'],
                'backdrop_path' => $images['backdrop_path'],
            ]);
        } else {
            $updates = [];

            if (empty($franchise->overview) && ! empty($collectionDetails['overview'])) {
                $updates['overview'] = $collectionDetails['overview'];
            }

            if (empty($franchise->poster_path) || empty($franchise->backdrop_path)) {
                $images = $this->tmdb->downloadCollectionImages([
                    'poster_path' => empty($franchise->poster_path) ? $imageSource['poster_path'] : null,
                    'backdrop_path' => empty($franchise->backdrop_path) ? $imageSource['backdrop_path'] : null,
                ]);

                if (empty($franchise->poster_path) && ! empty($images['poster_path'])) {
                    $updates['poster_path'] = $images['poster_path'];
                }
                if (empty($franchise->backdrop_path) && ! empty($images['backdrop_path'])) {
                    $updates['backdrop_path'] = $images['backdrop_path'];
                }
            }

            if ($updates !== []) {
                $franchise->update($updates);
            }
        }

        if ((int) $movie->franchise_id !== $franchise->id) {
            $movie->forceFill(['franchise_id' => $franchise->id])->saveQuietly();
        }

        return $franchise;
    }

    /**
     * Sincroniza colecciones de películas existentes con tmdb_id.
     *
     * @return array{processed: int, linked: int, collections_created: int}
     */
    public function syncAllMissing(bool $force = false, int $limit = 0, ?callable $onProgress = null): array
    {
        if (! $this->tmdb->hasApiKey()) {
            return ['processed' => 0, 'linked' => 0, 'collections_created' => 0];
        }

        $beforeCount = Franchise::query()->count();
        $processed = 0;
        $linked = 0;

        $query = Movie::query()
            ->whereNotNull('tmdb_id')
            ->when(! $force, fn ($q) => $q->whereNull('franchise_id'))
            ->orderBy('id');

        $query->chunkById(50, function ($movies) use (&$processed, &$linked, $limit, $onProgress): bool {
            foreach ($movies as $movie) {
                if ($limit > 0 && $processed >= $limit) {
                    return false;
                }

                $processed++;
                $franchise = $this->syncForMovie($movie);
                if ($franchise !== null) {
                    $linked++;
                }

                if ($onProgress !== null) {
                    $onProgress($movie, $franchise, $processed);
                }
            }

            return true;
        });

        $afterCount = Franchise::query()->count();

        return [
            'processed' => $processed,
            'linked' => $linked,
            'collections_created' => max(0, $afterCount - $beforeCount),
        ];
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'coleccion';
        $slug = $base;
        $counter = 2;

        while (Franchise::query()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
