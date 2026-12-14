<?php

namespace App\Services;

use App\Support\CertificateAuthority;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Integración con IMDb.
 *
 * IMDb no ofrece una API pública oficial con clave, por lo que se consumen sus
 * endpoints públicos de sugerencias (búsqueda por título) y el espejo de metadatos
 * de Cinemeta, que expone el mismo dataset de IMDb (reparto, dirección, rating,
 * duración, tráiler de YouTube) indexado por su identificador `ttXXXXXXX`.
 */
class ImdbService
{
    public function __construct(protected ImageService $images) {}

    /**
     * Busca películas por título usando el endpoint público de sugerencias de IMDb.
     *
     * @return array<int, array{imdb_id: string, title: string, year: ?int, poster: ?string, cast: ?string, type: string}>
     */
    public function searchMovies(string $query, int $limit = 10): array
    {
        $query = trim($query);
        if (strlen($query) < 2) {
            return [];
        }

        $cacheKey = 'imdb.search.'.md5($query);

        $results = Cache::remember($cacheKey, now()->addHours(12), function () use ($query) {
            $prefix = strtolower(substr($query, 0, 1));
            $url = config('services.imdb.suggestion_url').'/'.$prefix.'/'.rawurlencode($query).'.json';

            $response = Http::withOptions(CertificateAuthority::options())
                ->timeout(15)
                ->withHeaders(['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/124.0 Safari/537.36'])
                ->get($url);

            if (! $response->successful()) {
                return [];
            }

            return $response->json('d', []);
        });

        return collect($results)
            ->filter(fn ($item) => isset($item['id'], $item['l']))
            ->filter(fn ($item) => in_array($item['q'] ?? 'feature', ['feature', 'TV movie', 'video'], true))
            ->take($limit)
            ->map(fn ($item) => [
                'imdb_id' => $item['id'],
                'title' => $item['l'],
                'year' => isset($item['y']) ? (int) $item['y'] : null,
                'poster' => $this->upgradeImageUrl($item['i']['imageUrl'] ?? null),
                'cast' => $item['s'] ?? null,
                'type' => $item['q'] ?? 'feature',
            ])
            ->values()
            ->all();
    }

    /**
     * Busca series por título usando el endpoint público de sugerencias de IMDb.
     *
     * @return array<int, array{imdb_id: string, title: string, year: ?int, poster: ?string, cast: ?string, type: string}>
     */
    public function searchSeries(string $query, int $limit = 10): array
    {
        $query = trim($query);
        if (strlen($query) < 2) {
            return [];
        }

        $cacheKey = 'imdb.search.series.'.md5($query);

        $results = Cache::remember($cacheKey, now()->addHours(12), function () use ($query) {
            $prefix = strtolower(substr($query, 0, 1));
            $url = config('services.imdb.suggestion_url').'/'.$prefix.'/'.rawurlencode($query).'.json';

            $response = Http::withOptions(CertificateAuthority::options())
                ->timeout(15)
                ->withHeaders(['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/124.0 Safari/537.36'])
                ->get($url);

            if (! $response->successful()) {
                return [];
            }

            return $response->json('d', []);
        });

        return collect($results)
            ->filter(fn ($item) => isset($item['id'], $item['l']))
            ->filter(function ($item) {
                $q = strtolower((string) ($item['q'] ?? ''));
                $qid = strtolower((string) ($item['qid'] ?? ''));

                return str_contains($q, 'tv') || str_contains($q, 'series') || str_contains($qid, 'tv');
            })
            ->take($limit)
            ->map(fn ($item) => [
                'imdb_id' => $item['id'],
                'title' => $item['l'],
                'year' => isset($item['y']) ? (int) $item['y'] : null,
                'poster' => $this->upgradeImageUrl($item['i']['imageUrl'] ?? null),
                'cast' => $item['s'] ?? null,
                'type' => 'series',
            ])
            ->values()
            ->all();
    }

    /**
     * Obtiene la ficha completa de una serie de IMDb / Cinemeta a partir de su id `ttXXXXXXX`.
     */
    public function getSeriesDetails(string $imdbId): array
    {
        if (! str_starts_with($imdbId, 'tt')) {
            return [];
        }

        $cacheKey = 'imdb.series.'.$imdbId;

        return Cache::remember($cacheKey, now()->addDay(), function () use ($imdbId) {
            $url = config('services.imdb.series_meta_url').'/'.$imdbId.'.json';

            $response = Http::withOptions(CertificateAuthority::options())
                ->timeout(20)
                ->withHeaders(['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/124.0 Safari/537.36'])
                ->get($url);

            if (! $response->successful()) {
                return [];
            }

            $meta = $response->json('meta', []);
            if ($meta === []) {
                return [];
            }

            $firstAirYear = null;
            if (isset($meta['year'])) {
                if (is_numeric($meta['year'])) {
                    $firstAirYear = (int) $meta['year'];
                } elseif (preg_match('/(\d{4})/', (string) $meta['year'], $matches)) {
                    $firstAirYear = (int) $matches[1];
                }
            }

            $trailer = collect($meta['trailers'] ?? [])
                ->firstWhere('type', 'Trailer') ?? collect($meta['trailers'] ?? [])->first();
            $trailerId = $trailer['source'] ?? null;

            $videos = $meta['videos'] ?? [];
            $seasonsCount = collect($videos)->pluck('season')->filter(fn ($s) => is_numeric($s) && $s > 0)->max() ?: 1;

            return [
                'imdb_id' => $meta['imdb_id'] ?? $imdbId,
                'tmdb_id' => isset($meta['moviedb_id']) ? (int) $meta['moviedb_id'] : null,
                'title' => $meta['name'] ?? null,
                'original_title' => null,
                'synopsis' => $meta['description'] ?? null,
                'first_air_year' => $firstAirYear,
                'end_year' => null,
                'status' => 'published',
                'rating_imdb' => isset($meta['imdbRating']) ? (float) $meta['imdbRating'] : null,
                'rating_tmdb' => isset($meta['imdbRating']) ? (float) $meta['imdbRating'] : null,
                'trailer_youtube_id' => $trailerId,
                'number_of_seasons' => $seasonsCount,
                'number_of_episodes' => count($videos),
                'genres' => array_values(array_filter($meta['genres'] ?? $meta['genre'] ?? [])),
                'cast' => array_values(array_filter($meta['cast'] ?? [])),
                'creators' => array_values(array_filter($meta['writer'] ?? [])),
                'poster_url' => $this->upgradeImageUrl($meta['poster'] ?? "https://images.metahub.space/poster/large/{$imdbId}/img"),
                'backdrop_url' => $this->upgradeImageUrl($meta['background'] ?? "https://images.metahub.space/background/large/{$imdbId}/img"),
                'videos' => $videos,
            ];
        });
    }

    /**
     * Obtiene la ficha completa de una película de IMDb a partir de su id `ttXXXXXXX`.
     */
    public function getMovieDetails(string $imdbId): array
    {
        if (! str_starts_with($imdbId, 'tt')) {
            return [];
        }

        $cacheKey = 'imdb.movie.'.$imdbId;

        return Cache::remember($cacheKey, now()->addDay(), function () use ($imdbId) {
            $url = config('services.imdb.meta_url').'/'.$imdbId.'.json';

            $response = Http::withOptions(CertificateAuthority::options())
                ->timeout(20)
                ->withHeaders(['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/124.0 Safari/537.36'])
                ->get($url);

            if (! $response->successful()) {
                return [];
            }

            $meta = $response->json('meta', []);
            if ($meta === []) {
                return [];
            }

            $runtime = null;
            if (preg_match('/(\d+)\s*min/i', (string) ($meta['runtime'] ?? ''), $matches)) {
                $runtime = (int) $matches[1];
            }

            $trailer = collect($meta['trailerStreams'] ?? [])
                ->firstWhere('source', 'Trailer') ?? collect($meta['trailerStreams'] ?? [])->first();

            return [
                'imdb_id' => $meta['imdb_id'] ?? $imdbId,
                'tmdb_id' => isset($meta['moviedb_id']) ? (int) $meta['moviedb_id'] : null,
                'title' => $meta['name'] ?? null,
                'original_title' => null,
                'synopsis' => $meta['description'] ?? null,
                'release_year' => isset($meta['year']) ? (int) $meta['year'] : null,
                'duration_minutes' => $runtime,
                'rating_imdb' => isset($meta['imdbRating']) ? (float) $meta['imdbRating'] : null,
                'trailer_youtube_id' => $trailer['ytId'] ?? null,
                'genres' => array_values(array_filter($meta['genres'] ?? [])),
                'cast' => array_values(array_filter($meta['cast'] ?? [])),
                'directors' => array_values(array_filter($meta['director'] ?? [])),
                'writers' => array_values(array_filter($meta['writer'] ?? [])),
                'awards' => $meta['awards'] ?? null,
                'country' => $meta['country'] ?? null,
                'poster_url' => $this->upgradeImageUrl($meta['poster'] ?? "https://images.metahub.space/poster/large/{$imdbId}/img"),
                'backdrop_url' => $this->upgradeImageUrl($meta['background'] ?? "https://images.metahub.space/background/large/{$imdbId}/img"),
            ];
        });
    }

    /**
     * Descarga póster y backdrop de IMDb como WebP local.
     *
     * @return array{poster_path: ?string, backdrop_path: ?string}
     */
    public function downloadImages(array $details): array
    {
        $result = ['poster_path' => null, 'backdrop_path' => null];

        if (! empty($details['poster_url'])) {
            $result['poster_path'] = $this->images->downloadAsWebp($details['poster_url'], 'movies');
        }

        if (! empty($details['backdrop_url'])) {
            $result['backdrop_path'] = $this->images->downloadAsWebp($details['backdrop_url'], 'movies');
        }

        return $result;
    }

    public function downloadSeriesImages(array $details): array
    {
        $result = ['poster_path' => null, 'backdrop_path' => null];

        if (! empty($details['poster_url'])) {
            $result['poster_path'] = $this->images->downloadAsWebp($details['poster_url'], 'series');
        }

        if (! empty($details['backdrop_url'])) {
            $result['backdrop_path'] = $this->images->downloadAsWebp($details['backdrop_url'], 'series');
        }

        return $result;
    }

    /**
     * URL pública de la ficha en IMDb.
     */
    public function movieUrl(string $imdbId): string
    {
        return 'https://www.imdb.com/title/'.$imdbId.'/';
    }

    /**
     * Mejora la resolución de URLs de pósters/fondos procedentes de IMDb o Metahub.
     */
    public function upgradeImageUrl(?string $url): ?string
    {
        $url = trim((string) $url);
        if ($url === '') {
            return null;
        }

        if (str_contains($url, 'images.metahub.space')) {
            return str_replace(['/small/', '/medium/'], '/large/', $url);
        }

        if (str_contains($url, 'media-amazon.com/images/') && str_contains($url, '_V1_')) {
            return (string) preg_replace('/\._V1_[^.]*\.(jpg|jpeg|png|webp)$/i', '._V1_FMjpg_UX1000_.$1', $url);
        }

        return $url;
    }
}
