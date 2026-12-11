<?php

namespace App\Services;

use App\Support\CertificateAuthority;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class TmdbService
{
    protected string $apiKey;

    protected string $baseUrl;

    protected string $imageBaseUrl;

    protected string $language;

    public function __construct(
        protected ImageService $images,
        protected SettingsService $settings,
    ) {
        $this->apiKey = $this->resolveApiKey();
        $this->baseUrl = rtrim((string) config('services.tmdb.base_url'), '/');
        $this->imageBaseUrl = rtrim((string) config('services.tmdb.image_base_url'), '/');
        $this->language = (string) config('services.tmdb.language', 'es-MX');
    }

    /**
     * La clave guardada en el panel de configuración tiene prioridad sobre el .env.
     */
    protected function resolveApiKey(): string
    {
        $stored = $this->settings->get('tmdb_api_key');

        if ($stored !== null && $stored !== '') {
            return $stored;
        }

        return (string) config('services.tmdb.key');
    }

    public function hasApiKey(): bool
    {
        if ($this->apiKey === '' || str_contains($this->apiKey, 'your_tmdb_api_key')) {
            return false;
        }

        return true;
    }

    public function apiKey(): string
    {
        return $this->apiKey;
    }

    public function searchMovies(string $query, int $page = 1): array
    {
        if (! $this->hasApiKey()) {
            return [];
        }

        $cacheKey = 'tmdb.search.'.md5($this->apiKey.'|'.$query.'|'.$page);

        return Cache::remember($cacheKey, now()->addHours(12), function () use ($query, $page) {
            $response = Http::withOptions(CertificateAuthority::options())
                ->timeout(15)
                ->get($this->baseUrl.'/search/movie', [
                    'api_key' => $this->apiKey,
                    'language' => $this->language,
                    'query' => $query,
                    'include_adult' => 'false',
                    'page' => $page,
                ]);

            if (! $response->successful()) {
                return [];
            }

            return $response->json('results', []);
        });
    }

    public function searchTv(string $query, int $page = 1): array
    {
        if (! $this->hasApiKey()) {
            return [];
        }

        $cacheKey = 'tmdb.search.tv.'.md5($this->apiKey.'|'.$query.'|'.$page);

        return Cache::remember($cacheKey, now()->addHours(12), function () use ($query, $page) {
            $response = Http::withOptions(CertificateAuthority::options())
                ->timeout(15)
                ->get($this->baseUrl.'/search/tv', [
                    'api_key' => $this->apiKey,
                    'language' => $this->language,
                    'query' => $query,
                    'include_adult' => 'false',
                    'page' => $page,
                ]);

            if (! $response->successful()) {
                return [];
            }

            return $response->json('results', []);
        });
    }

    public function getTvDetails(int $tmdbId): array
    {
        if (! $this->hasApiKey()) {
            return [];
        }

        $cacheKey = 'tmdb.tv.'.md5($this->apiKey.'|'.$tmdbId);

        return Cache::remember($cacheKey, now()->addDay(), function () use ($tmdbId) {
            $response = Http::withOptions(CertificateAuthority::options())
                ->timeout(20)
                ->get($this->baseUrl.'/tv/'.$tmdbId, [
                    'api_key' => $this->apiKey,
                    'language' => $this->language,
                    'append_to_response' => 'videos,credits,external_ids,images',
                ]);

            if (! $response->successful()) {
                return [];
            }

            return $response->json() ?? [];
        });
    }

    public function getSeasonDetails(int $tmdbId, int $seasonNumber): array
    {
        if (! $this->hasApiKey()) {
            return [];
        }

        $cacheKey = 'tmdb.tv.season.'.md5($this->apiKey.'|'.$tmdbId.'|'.$seasonNumber);

        return Cache::remember($cacheKey, now()->addDay(), function () use ($tmdbId, $seasonNumber) {
            $response = Http::withOptions(CertificateAuthority::options())
                ->timeout(20)
                ->get($this->baseUrl.'/tv/'.$tmdbId.'/season/'.$seasonNumber, [
                    'api_key' => $this->apiKey,
                    'language' => $this->language,
                ]);

            if (! $response->successful()) {
                return [];
            }

            return $response->json() ?? [];
        });
    }

    public function getMovieDetails(int $tmdbId): array
    {
        if (! $this->hasApiKey()) {
            return [];
        }

        $cacheKey = 'tmdb.movie.'.md5($this->apiKey.'|'.$tmdbId);

        return Cache::remember($cacheKey, now()->addDay(), function () use ($tmdbId) {
            $response = Http::withOptions(CertificateAuthority::options())
                ->timeout(20)
                ->get($this->baseUrl.'/movie/'.$tmdbId, [
                    'api_key' => $this->apiKey,
                    'language' => $this->language,
                    'append_to_response' => 'videos,credits,external_ids,images',
                ]);

            if (! $response->successful()) {
                return [];
            }

            return $response->json() ?? [];
        });
    }

    /**
     * Resuelve un IMDb id a una película de TMDB.
     */
    public function findByImdbId(string $imdbId): ?array
    {
        if (! $this->hasApiKey() || $imdbId === '') {
            return null;
        }

        $cacheKey = 'tmdb.find.imdb.'.md5($this->apiKey.'|'.$imdbId);

        return Cache::remember($cacheKey, now()->addWeek(), function () use ($imdbId) {
            $response = Http::withOptions(CertificateAuthority::options())
                ->timeout(15)
                ->get($this->baseUrl.'/find/'.$imdbId, [
                    'api_key' => $this->apiKey,
                    'language' => $this->language,
                    'external_source' => 'imdb_id',
                ]);

            if (! $response->successful()) {
                return null;
            }

            $results = $response->json('movie_results', []);

            return $results[0] ?? null;
        });
    }

    /**
     * Resuelve un IMDb id a una serie de TV de TMDB.
     */
    public function findTvByImdbId(string $imdbId): ?array
    {
        if (! $this->hasApiKey() || $imdbId === '') {
            return null;
        }

        $cacheKey = 'tmdb.find.tv.imdb.'.md5($this->apiKey.'|'.$imdbId);

        return Cache::remember($cacheKey, now()->addWeek(), function () use ($imdbId) {
            $response = Http::withOptions(CertificateAuthority::options())
                ->timeout(15)
                ->get($this->baseUrl.'/find/'.$imdbId, [
                    'api_key' => $this->apiKey,
                    'language' => $this->language,
                    'external_source' => 'imdb_id',
                ]);

            if (! $response->successful()) {
                return null;
            }

            $results = $response->json('tv_results', []);

            return $results[0] ?? null;
        });
    }

    /**
     * Valida una API key contra TMDB sin guardarla.
     *
     * @return array{valid: bool, message: string, username: ?string}
     */
    public function validateApiKey(string $apiKey): array
    {
        if (trim($apiKey) === '') {
            return ['valid' => false, 'message' => 'La API key está vacía.', 'username' => null];
        }

        try {
            $response = Http::withOptions(CertificateAuthority::options())
                ->timeout(15)
                ->get($this->baseUrl.'/account', ['api_key' => $apiKey]);
        } catch (\Throwable $exception) {
            return ['valid' => false, 'message' => 'No se pudo contactar con TMDB: '.$exception->getMessage(), 'username' => null];
        }

        if ($response->successful()) {
            return [
                'valid' => true,
                'message' => 'API key válida.',
                'username' => $response->json('username'),
            ];
        }

        $message = $response->json('status_message') ?? $response->body();
        if (is_string($message) && str_contains($message, 'Invalid API key')) {
            $message = 'La API key no es válida.';
        }

        return ['valid' => false, 'message' => $message, 'username' => null];
    }

    /**
     * Descarga póster y backdrop y los guarda como WebP local.
     *
     * @return array{poster_path: ?string, backdrop_path: ?string}
     */
    public function downloadImages(array $details): array
    {
        $result = ['poster_path' => null, 'backdrop_path' => null];

        if (! empty($details['poster_path'])) {
            $result['poster_path'] = $this->images->downloadAsWebp(
                $this->imageBaseUrl.'/original'.$details['poster_path'],
                'movies'
            );
        }

        if (! empty($details['backdrop_path'])) {
            $result['backdrop_path'] = $this->images->downloadAsWebp(
                $this->imageBaseUrl.'/original'.$details['backdrop_path'],
                'movies'
            );
        }

        return $result;
    }

    public function downloadTvImages(array $details): array
    {
        $result = ['poster_path' => null, 'backdrop_path' => null];

        if (! empty($details['poster_path'])) {
            $result['poster_path'] = $this->images->downloadAsWebp(
                $this->imageBaseUrl.'/original'.$details['poster_path'],
                'series'
            );
        }

        if (! empty($details['backdrop_path'])) {
            $result['backdrop_path'] = $this->images->downloadAsWebp(
                $this->imageBaseUrl.'/original'.$details['backdrop_path'],
                'series'
            );
        }

        return $result;
    }

    /**
     * Miniatura cuadrada de una persona (reparto / dirección).
     */
    public function downloadPersonImage(string $profilePath): ?string
    {
        if ($profilePath === '') {
            return null;
        }

        return $this->images->downloadSquareThumbnail(
            $this->imageBaseUrl.'/w185'.$profilePath,
            300,
            'people'
        );
    }

    public function posterUrl(?string $path): ?string
    {
        return $path ? $this->imageBaseUrl.'/w500'.$path : null;
    }
}
