<?php

namespace App\Services\Scraper;

use App\Jobs\EnrichMediaWithAiJob;
use App\Models\Movie;
use App\Models\Quality;
use App\Models\Torrent;
use App\Services\DeepSeekService;
use App\Services\ImageService;
use App\Services\MediaNormalizer;
use App\Services\MovieMetadataService;
use App\Services\TorrentParserService;
use App\Services\TranslationService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class CinecalidadImporter
{
    protected ?string $lastError = null;

    public function __construct(
        protected CinecalidadClient $client,
        protected CinecalidadParser $parser,
        protected MovieMetadataService $movieMetadata,
        protected ImageService $images,
        protected TranslationService $translator,
        protected MediaNormalizer $normalizer,
        protected TorrentParserService $torrentParser,
    ) {}

    public function getLastError(): ?string
    {
        return $this->lastError;
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, pagination: array<string, mixed>}
     */
    public function getMoviesCatalog(int $page = 1, string $search = ''): array
    {
        $html = $this->client->getMoviesCatalogHtml($page, $search);
        if (! $html) {
            return [
                'items' => [],
                'pagination' => ['current_page' => $page, 'has_next' => false, 'has_prev' => false, 'pages' => [1]],
            ];
        }

        $cards = $this->parser->parseMovieCards($html, $this->client->getBaseUrl());
        $pagination = $this->parser->parsePagination($html, $page);

        return [
            'items' => $this->annotateCards($cards),
            'pagination' => $pagination,
        ];
    }

    public function importMovieByUrl(string $url, bool $downloadImages = true): ?Movie
    {
        $this->lastError = null;

        $html = $this->client->fetchHtml($url, false);
        if (! $html) {
            $this->lastError = 'No se pudo obtener la ficha desde Cinecalidad.';
            Log::error("CinecalidadImporter: No se pudo obtener HTML de {$url}");

            return null;
        }

        $data = $this->parser->parseMovieDetail($html, $url);
        if (! $data) {
            $this->lastError = 'No se pudieron extraer los datos de la ficha en Cinecalidad.';
            Log::warning("CinecalidadImporter: Parseo fallido para {$url}");

            return null;
        }

        // 1. Extraer todos los magnets disponibles (1080p y 4K UHD) desde protect/ver.php
        $magnets = [];
        foreach ($data['protect_links'] as $link) {
            $protectHtml = $this->client->fetchProtectHtml($link['url']);
            if (! $protectHtml) {
                continue;
            }

            $extracted = $this->parser->extractMagnetFromProtectHtml($protectHtml);
            if (! $extracted) {
                continue;
            }

            $quality = $this->normalizer->normalizeQuality($link['quality']);
            $hashKey = $extracted['info_hash'] ?: md5($extracted['magnet_link']);
            $sizeMeta = $this->resolveMetadataFromHash($extracted['info_hash']);
            $magnets[$hashKey] = [
                'quality' => $quality,
                'magnet_link' => $extracted['magnet_link'],
                'info_hash' => $extracted['info_hash'],
                'audio_languages' => $this->normalizer->normalizeAudioLanguages($extracted['audio_languages']),
                'file_size' => $sizeMeta['file_size'],
                'file_size_bytes' => $sizeMeta['file_size_bytes'],
            ];
        }

        if (empty($magnets)) {
            $this->lastError = 'No se encontraron enlaces BitTorrent (magnet) válidos en esta ficha.';
            Log::warning("CinecalidadImporter: Sin magnets válidos para {$data['title']} ({$url})");

            return null;
        }

        // 2. Buscar película existente en BD (por slug, título, título original o TMDb)
        $targetSlug = Str::slug($data['title'].($data['year'] ? "-{$data['year']}" : ''));
        $existing = Movie::query()
            ->where('slug', $targetSlug)
            ->orWhere('title', $data['title'])
            ->orWhere('original_title', $data['title'])
            ->first();

        $movie = $existing ?: new Movie;

        // 3. Enriquecer solo si es nueva o si aún le faltan metadatos
        $enriched = false;
        if (! $existing || empty($existing->tmdb_id)) {
            try {
                $candidates = $this->movieMetadata->search($data['title']);
                $candidate = $data['year']
                    ? ($candidates->first(fn ($c) => ($c['year'] ?? null) === $data['year']) ?? $candidates->first())
                    : $candidates->first();

                if ($candidate) {
                    $payload = $this->movieMetadata->prepare($candidate['source'], $candidate['id']);

                    if (! $existing && ! empty($payload['tmdb_id'])) {
                        $movie = Movie::where('tmdb_id', $payload['tmdb_id'])->first() ?? $movie;
                    }

                    $movie = $this->movieMetadata->applyTo($movie, $payload);
                    $enriched = true;
                }
            } catch (\Throwable $metaEx) {
                Log::warning("CinecalidadImporter: TMDb/IMDb falló para {$data['title']}: {$metaEx->getMessage()}");
            }
        }

        if (! $enriched && ! $movie->exists) {
            $movie->title = $data['title'];
            $movie->release_year = $data['year'];
            $movie->synopsis = $this->translator->toSpanish($data['synopsis']);
            $movie->slug = $targetSlug;
        }

        if ($downloadImages && empty($movie->poster_path) && ! empty($data['poster_url'])) {
            try {
                $movie->poster_path = $this->images->downloadAsWebp($data['poster_url'], 'movies');
            } catch (\Throwable $imgEx) {
                Log::warning("CinecalidadImporter: Error descargando póster para {$movie->title}: {$imgEx->getMessage()}");
            }
        }

        $wasExisting = $movie->exists;
        $movie->status = 'published';
        $this->guardUniqueIdentifiers($movie, Movie::class);
        $movie->save();

        if ($wasExisting) {
            $movie->touch();
        }

        // 4. Guardar torrents Latino/Dual sin pisar torrents existentes en Castellano
        foreach ($magnets as $item) {
            Quality::firstOrCreate(['name' => $item['quality']], MediaNormalizer::qualityAttributes($item['quality']));

            $existingTorrent = ! empty($item['info_hash'])
                ? Torrent::where('info_hash', $item['info_hash'])->first()
                : null;

            if (! $existingTorrent) {
                $existingTorrent = Torrent::query()
                    ->where('movie_id', $movie->id)
                    ->where('quality', $item['quality'])
                    ->whereJsonContains('audio_languages', 'lat')
                    ->first();
            }

            if ($existingTorrent) {
                $existingTorrent->update([
                    'movie_id' => $movie->id,
                    'quality' => $item['quality'],
                    'magnet_link' => $item['magnet_link'],
                    'audio_languages' => $item['audio_languages'],
                    'file_size' => $item['file_size'] ?? $existingTorrent->file_size,
                    'file_size_bytes' => $item['file_size_bytes'] ?? $existingTorrent->file_size_bytes,
                    'is_verified' => true,
                ]);
            } else {
                Torrent::create([
                    'movie_id' => $movie->id,
                    'quality' => $item['quality'],
                    'magnet_link' => $item['magnet_link'],
                    'info_hash' => $item['info_hash'],
                    'audio_languages' => $item['audio_languages'],
                    'file_size' => $item['file_size'],
                    'file_size_bytes' => $item['file_size_bytes'],
                    'is_verified' => true,
                ]);
            }
        }

        if ($movie->ai_enriched_at === null && app(DeepSeekService::class)->shouldAutoEnrich()) {
            EnrichMediaWithAiJob::dispatch('movie', $movie->id);
        }

        return $movie;
    }

    /**
     * @param  array<int, array<string, mixed>>  $cards
     * @return array<int, array<string, mixed>>
     */
    protected function annotateCards(array $cards): array
    {
        if (empty($cards)) {
            return [];
        }

        $slugs = array_values(array_unique(array_filter(array_column($cards, 'slug'))));
        $titles = array_values(array_unique(array_filter(array_column($cards, 'title'))));

        $candidates = Movie::query()
            ->with('torrents:id,movie_id,quality,audio_languages')
            ->where(function ($query) use ($slugs, $titles): void {
                foreach ($slugs as $slug) {
                    $base = (string) preg_replace('/-\d{4}$/', '', $slug);
                    $query->orWhere('slug', $slug)
                        ->orWhere('slug', 'like', $base.'-%');
                }
                if (! empty($titles)) {
                    $query->orWhereIn('title', $titles)
                        ->orWhereIn('original_title', $titles);
                }
            })
            ->get(['id', 'slug', 'title', 'original_title']);

        $bySlug = [];
        $byTitle = [];

        foreach ($candidates as $movie) {
            $bySlug[$movie->slug] = $movie;
            $bySlug[(string) preg_replace('/-\d{4}$/', '', $movie->slug)] ??= $movie;
            $byTitle[mb_strtolower((string) $movie->title)] = $movie;
            if (! empty($movie->original_title)) {
                $byTitle[mb_strtolower((string) $movie->original_title)] ??= $movie;
            }
        }

        $results = [];
        foreach ($cards as $card) {
            $baseSlug = (string) preg_replace('/-\d{4}$/', '', (string) $card['slug']);
            $existing = $bySlug[$card['slug']]
                ?? $bySlug[$baseSlug]
                ?? $byTitle[mb_strtolower((string) $card['title'])]
                ?? null;

            $hasLat = false;
            $hasCas = false;
            if ($existing) {
                foreach ($existing->torrents as $torrent) {
                    $langs = is_array($torrent->audio_languages) ? $torrent->audio_languages : [];
                    if (in_array('lat', $langs, true)) {
                        $hasLat = true;
                    }
                    if (in_array('cas', $langs, true)) {
                        $hasCas = true;
                    }
                }
            }

            $card['is_imported'] = $hasLat;
            $card['has_cas'] = $hasCas;
            $card['has_lat'] = $hasLat;
            $card['existing_id'] = $existing?->id;
            $results[] = $card;
        }

        return $results;
    }

    /**
     * Busca la película en Cinecalidad por título/año y adjunta sus enlaces Latino sin crear duplicados.
     */
    public function attachLatinoByMovie(Movie $movie): bool
    {
        if ($movie->torrents()->whereJsonContains('audio_languages', 'lat')->exists()) {
            return false;
        }

        $targetSlugs = array_values(array_unique(array_filter([
            Str::slug((string) $movie->title),
            ! empty($movie->original_title) ? Str::slug((string) $movie->original_title) : '',
        ])));

        if (empty($targetSlugs)) {
            return false;
        }

        $queries = array_values(array_unique(array_filter([
            trim((string) $movie->title),
            ! empty($movie->original_title) ? trim((string) $movie->original_title) : '',
        ])));

        foreach ($queries as $query) {
            $catalog = $this->getMoviesCatalog(1, $query);
            foreach ($catalog['items'] ?? [] as $card) {
                $cardTitleSlug = Str::slug((string) ($card['title'] ?? ''));
                if ($cardTitleSlug === '' || ! in_array($cardTitleSlug, $targetSlugs, true)) {
                    continue;
                }

                if ($movie->release_year && ! empty($card['year']) && abs((int) $card['year'] - (int) $movie->release_year) > 1) {
                    continue;
                }

                $updated = $this->importMovieByUrl((string) $card['url'], false);
                if ($updated && $updated->torrents()->whereJsonContains('audio_languages', 'lat')->exists()) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Sincroniza estrenos recientes de Cinecalidad que aún no tengan versión Latino en la BD.
     *
     * @return array{imported: int}
     */
    public function syncLatestMovies(int $limit = 3): array
    {
        if ($limit <= 0) {
            return ['imported' => 0];
        }

        $catalog = $this->getMoviesCatalog(1);
        $imported = 0;

        foreach ($catalog['items'] ?? [] as $card) {
            if ($imported >= $limit) {
                break;
            }

            if (! empty($card['is_imported'])) {
                continue;
            }

            $movie = $this->importMovieByUrl((string) ($card['url'] ?? ''), true);
            if ($movie) {
                $imported++;
            }
        }

        return ['imported' => $imported];
    }

    /**
     * Intenta resolver el tamaño real del torrent consultando itorrents.org por info_hash.
     *
     * @return array{file_size: ?string, file_size_bytes: ?int}
     */
    public function resolveMetadataFromHash(?string $infoHash): array
    {
        if (empty($infoHash)) {
            return ['file_size' => null, 'file_size_bytes' => null];
        }

        $hashUpper = strtoupper(trim($infoHash));
        $url = "https://itorrents.org/torrent/{$hashUpper}.torrent";

        try {
            $request = Http::timeout(6)->withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36',
            ]);

            if (app()->isLocal()) {
                $request = $request->withoutVerifying();
            }

            $response = $request->get($url);
            $body = $response->body();

            if (! $response->successful() || strlen($body) < 60 || ! str_contains($body, 'info')) {
                return ['file_size' => null, 'file_size_bytes' => null];
            }

            $tmp = tempnam(sys_get_temp_dir(), 'cine_tor_');
            if ($tmp === false) {
                return ['file_size' => null, 'file_size_bytes' => null];
            }

            try {
                file_put_contents($tmp, $body);
                $parsed = $this->torrentParser->parse($tmp);

                return [
                    'file_size' => $parsed['file_size'] ?: null,
                    'file_size_bytes' => $parsed['file_size_bytes'] > 0 ? (int) $parsed['file_size_bytes'] : null,
                ];
            } finally {
                @unlink($tmp);
            }
        } catch (\Throwable $e) {
            Log::debug("CinecalidadImporter: No se pudo resolver tamaño para {$hashUpper}: {$e->getMessage()}");

            return ['file_size' => null, 'file_size_bytes' => null];
        }
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    private function guardUniqueIdentifiers(Model $model, string $modelClass): void
    {
        $excludeId = $model->id;

        foreach (['tmdb_id', 'imdb_id'] as $column) {
            if (empty($model->{$column})) {
                continue;
            }

            $taken = $modelClass::withTrashed()
                ->where($column, $model->{$column})
                ->when($excludeId, fn ($q) => $q->where('id', '!=', $excludeId))
                ->exists();

            if ($taken) {
                $model->{$column} = null;
            }
        }

        if (! empty($model->slug)) {
            $slugTaken = $modelClass::withTrashed()
                ->where('slug', $model->slug)
                ->when($excludeId, fn ($q) => $q->where('id', '!=', $excludeId))
                ->exists();

            if ($slugTaken) {
                $model->slug .= '-'.Str::lower(Str::random(4));
            }
        }
    }
}
