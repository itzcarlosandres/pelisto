<?php

namespace App\Services\Scraper;

use App\Jobs\EnrichMediaWithAiJob;
use App\Models\Episode;
use App\Models\Genre;
use App\Models\Movie;
use App\Models\Quality;
use App\Models\Season;
use App\Models\Series;
use App\Models\Setting;
use App\Models\Torrent;
use App\Services\DeepSeekService;
use App\Services\ImageService;
use App\Services\MediaNormalizer;
use App\Services\MovieMetadataService;
use App\Services\SeriesMetadataService;
use App\Services\SettingsService;
use App\Services\Storage\TorrentStorageService;
use App\Services\TranslationService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class MejortorrentImporter
{
    protected ?string $lastError = null;

    public function __construct(
        protected MejortorrentClient $client,
        protected MejortorrentParser $parser,
        protected TorrentStorageService $torrentStorage,
        protected MovieMetadataService $movieMetadata,
        protected SeriesMetadataService $seriesMetadata,
        protected ImageService $images,
        protected TranslationService $translator,
        protected MediaNormalizer $normalizer,
    ) {}

    public function getLastError(): ?string
    {
        return $this->lastError;
    }

    /**
     * Importa una película completa desde su URL en DonTorrent / MejorTorrent.
     */
    public function importMovieByUrl(string $url, bool $downloadImages = true, bool $includeSiblingQualities = true): ?Movie
    {
        $this->lastError = null;

        $html = $this->client->fetchHtml($url, false);
        if (! $html) {
            $this->lastError = $this->client->wasCaptchaRequired()
                ? 'Cloudflare bloqueó el acceso a la ficha (reto/captcha requerido).'
                : 'No se pudo obtener el HTML de la ficha.';
            Log::error("MejortorrentImporter: No se pudo obtener el HTML de {$url}");

            return null;
        }

        $data = $this->parser->parseMovieDetail($html, $url);
        if (! $data) {
            $this->lastError = 'No se pudieron extraer los datos de la ficha (HTML inesperado).';
            Log::warning("MejortorrentImporter: No se pudieron parsear los datos de {$url}");

            return null;
        }

        // 1. Resolver el PoW y descargar el archivo .torrent
        $torrentInfo = null;
        $quality = $this->normalizer->normalizeQuality($data['quality']);
        $this->ensureQuality($quality);
        try {
            $challenge = $this->client->requestPowChallenge($data['content_id'], $data['tabla'], $url);
            if ($challenge) {
                $nonce = $this->client->solvePoW($challenge, 3);
                $downloadUrl = $this->client->validatePow($challenge, $nonce, $data['content_id'], $url);

                if ($downloadUrl) {
                    $torrentBinary = $this->client->downloadBinary($downloadUrl, $url);
                    if ($torrentBinary && strlen($torrentBinary) > 100) {
                        $torrentInfo = $this->torrentStorage->storeTorrent(
                            $torrentBinary,
                            $data['title'],
                            $quality,
                            $downloadUrl
                        );
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::error("MejortorrentImporter: Error al resolver PoW o guardar torrent para {$url}: {$e->getMessage()}");
        }

        // 2. Buscar si ya existe la película en el catálogo local
        $targetSlug = Str::slug($data['title'].($data['year'] ? "-{$data['year']}" : ''));
        $existing = Movie::where('slug', $targetSlug)
            ->orWhere('title', $data['title'])
            ->orWhere('title', $data['clean_title'])
            ->first();

        // No publicar una película nueva vacía ("Sin enlaces") si falló la descarga del .torrent
        if (! $existing && ! $torrentInfo) {
            $this->lastError = $this->client->wasCaptchaRequired()
                ? 'Cloudflare bloqueó la descarga del .torrent (reto/captcha requerido).'
                : 'No se pudo descargar el archivo .torrent desde el portal.';
            Log::warning("MejortorrentImporter: No se obtuvo archivo .torrent para {$data['title']}; se omite publicación sin enlaces.");

            return null;
        }

        $movie = $existing ?: new Movie;

        // 3. Enriquecer con TMDb / IMDb si es posible
        $enriched = false;
        try {
            $candidates = $this->movieMetadata->search($data['title']);
            $candidate = null;

            if ($data['year']) {
                $candidate = $candidates->first(fn ($c) => ($c['year'] ?? null) === $data['year'])
                    ?? $candidates->first();
            } else {
                $candidate = $candidates->first();
            }

            if ($candidate) {
                $payload = $this->movieMetadata->prepare($candidate['source'], $candidate['id']);

                if (! $existing && ! empty($payload['tmdb_id'])) {
                    $movie = Movie::where('tmdb_id', $payload['tmdb_id'])->first() ?? $movie;
                }

                $movie = $this->movieMetadata->applyTo($movie, $payload);
                $enriched = true;
            }
        } catch (\Throwable $metaEx) {
            Log::warning("MejortorrentImporter: Enriquecimiento TMDb/IMDb falló para {$data['title']}: {$metaEx->getMessage()}");
        }

        // 4. Si no se pudo enriquecer, aplicar datos directos de MejorTorrent
        if (! $enriched && ! $existing) {
            $movie->title = $data['title'];
            $movie->release_year = $data['year'];
            $movie->synopsis = $this->translator->toSpanish($data['synopsis']);
            $movie->status = 'published';
            $movie->slug = $targetSlug;
        }

        // Si no tiene portada (porque TMDb no devolvió imagen o falló), usar la portada del scraper
        if ($downloadImages && empty($movie->poster_path) && ! empty($data['poster_url'])) {
            try {
                $movie->poster_path = $this->images->downloadAsWebp($data['poster_url'], 'movies');
            } catch (\Throwable $imgEx) {
                Log::warning("MejortorrentImporter: No se pudo descargar portada de MejorTorrent para {$movie->title}: {$imgEx->getMessage()}");
            }
        }

        $wasExisting = $movie->exists;
        $movie->status = 'published';
        $this->guardUniqueIdentifiers($movie, Movie::class);
        $movie->save();

        if ($wasExisting) {
            $movie->touch();
        }

        $this->recordImportedSource('movie', (int) ($data['content_id'] ?? 0), (int) $movie->id);

        // 5. Vincular el registro de Torrent a la película
        if ($torrentInfo) {
            $existingByHash = ! empty($torrentInfo['info_hash'])
                ? Torrent::where('info_hash', $torrentInfo['info_hash'])->first()
                : null;

            if ($existingByHash) {
                $existingByHash->update([
                    'torrent_file_path' => $torrentInfo['path'],
                    'magnet_link' => $torrentInfo['magnet_link'],
                    'file_size' => $torrentInfo['file_size'],
                    'file_size_bytes' => $torrentInfo['file_size_bytes'],
                    'audio_languages' => $this->normalizer->normalizeAudioLanguages(['Castellano']),
                    'is_verified' => true,
                ]);
            } else {
                Torrent::updateOrCreate(
                    [
                        'movie_id' => $movie->id,
                        'quality' => $quality,
                    ],
                    [
                        'torrent_file_path' => $torrentInfo['path'],
                        'magnet_link' => $torrentInfo['magnet_link'],
                        'info_hash' => $torrentInfo['info_hash'],
                        'file_size' => $torrentInfo['file_size'],
                        'file_size_bytes' => $torrentInfo['file_size_bytes'],
                        'audio_languages' => $this->normalizer->normalizeAudioLanguages(['Castellano']),
                        'is_verified' => true,
                    ]
                );
            }
        }

        if ($movie->ai_enriched_at === null && app(DeepSeekService::class)->shouldAutoEnrich()) {
            EnrichMediaWithAiJob::dispatch('movie', $movie->id);
        }

        if ($includeSiblingQualities) {
            $this->importSiblingMovieQualities($movie, $url, $downloadImages);

            if ((bool) app(SettingsService::class)->get('cinecalidad_auto_cross', true)) {
                try {
                    app(CinecalidadImporter::class)->attachLatinoByMovie($movie);
                } catch (\Throwable $latEx) {
                    Log::warning("MejortorrentImporter: Cruce automático Cinecalidad falló para {$movie->title}: {$latEx->getMessage()}");
                }
            }
        }

        return $movie;
    }

    /**
     * Busca en los catálogos recientes (HD / 4K) otras calidades de la misma película y las adjunta.
     */
    protected function importSiblingMovieQualities(Movie $movie, string $primaryUrl, bool $downloadImages): void
    {
        $targetStem = $this->normalizeMatchSlug(Str::slug((string) $movie->title));
        if ($targetStem === '') {
            return;
        }

        $existingQualities = $movie->torrents()->pluck('quality')->all();

        foreach (['hd' => '1080p', '4k' => '2160p 4K'] as $catalogKey => $expectedQuality) {
            if (in_array($expectedQuality, $existingQualities, true)) {
                continue;
            }

            try {
                $catalog = $this->getMoviesCatalog(1, false, $catalogKey);
                foreach ($catalog['items'] ?? [] as $card) {
                    $cardUrl = (string) ($card['url'] ?? '');
                    if ($cardUrl === '' || $cardUrl === $primaryUrl) {
                        continue;
                    }

                    $cardStem = $this->normalizeMatchSlug((string) ($card['slug'] ?? ''));
                    if ($cardStem === $targetStem) {
                        $this->importMovieByUrl($cardUrl, $downloadImages, false);
                        $existingQualities[] = $expectedQuality;
                        break;
                    }
                }
            } catch (\Throwable $e) {
                Log::warning("MejortorrentImporter: No se pudo buscar calidad {$expectedQuality} para {$movie->title}: {$e->getMessage()}");
            }
        }
    }

    /**
     * Importa una serie completa con todos sus capítulos y torrents.
     */
    public function importSeriesByUrl(string $url, bool $downloadImages = true): ?Series
    {
        $this->lastError = null;

        $html = $this->client->fetchHtml($url, false);
        if (! $html) {
            $this->lastError = $this->client->wasCaptchaRequired()
                ? 'Cloudflare bloqueó el acceso a la ficha de la serie (reto/captcha requerido).'
                : 'No se pudo obtener el HTML de la serie.';
            Log::error("MejortorrentImporter: No se pudo obtener el HTML de la serie {$url}");

            return null;
        }

        $data = $this->parser->parseSeriesDetail($html, $url);
        if (! $data) {
            $this->lastError = 'No se pudieron extraer los datos de la serie (HTML inesperado).';
            Log::warning("MejortorrentImporter: No se pudieron parsear los datos de la serie {$url}");

            return null;
        }

        // 1. Buscar si la serie ya existe en la base de datos local
        $targetSlug = Str::slug($data['title']);
        $existing = Series::where('slug', $targetSlug)
            ->orWhere('title', $data['title'])
            ->first();

        $series = $existing ?: new Series;

        // 2. Enriquecer metadatos de la serie mediante TMDb / IMDb
        $enriched = false;
        try {
            $candidates = $this->seriesMetadata->search($data['title']);
            $candidate = $candidates->first();

            if ($candidate) {
                $payload = $this->seriesMetadata->prepare($candidate['source'], $candidate['id']);

                if (! $existing && ! empty($payload['tmdb_id'])) {
                    $series = Series::where('tmdb_id', $payload['tmdb_id'])->first() ?? $series;
                }

                $series = $this->seriesMetadata->applyTo($series, $payload);
                $enriched = true;
            }
        } catch (\Throwable $metaEx) {
            Log::warning("MejortorrentImporter: Enriquecimiento TMDb/IMDb falló para serie {$data['title']}: {$metaEx->getMessage()}");
        }

        // 3. Fallback a metadatos de MejorTorrent si no hubo enriquecimiento
        if (! $enriched && ! $existing) {
            $series->title = $data['title'];
            $series->synopsis = $this->translator->toSpanish($data['synopsis']);
            $series->status = 'published';
            $series->slug = $targetSlug;
        }

        // Si no tiene portada (porque TMDb no devolvió imagen o falló), usar la portada del scraper
        if ($downloadImages && empty($series->poster_path) && ! empty($data['poster_url'])) {
            try {
                $series->poster_path = $this->images->downloadAsWebp($data['poster_url'], 'series');
            } catch (\Throwable $imgEx) {
                Log::warning("MejortorrentImporter: No se pudo descargar portada de MejorTorrent para serie {$series->title}: {$imgEx->getMessage()}");
            }
        }

        $series->status = 'published';
        $this->guardUniqueIdentifiers($series, Series::class);
        $series->save();

        if (stripos($url, '/documental/') !== false) {
            $docGenre = Genre::firstOrCreate(
                ['slug' => 'documental'],
                ['name' => 'Documental']
            );
            $series->genres()->syncWithoutDetaching([$docGenre->id]);
        }

        // 3b. Completar temporadas y capítulos con TMDb/IMDb (pósteres e imágenes de episodio)
        if ($enriched && $downloadImages) {
            try {
                $this->seriesMetadata->syncSeasonsAndEpisodes($series);
            } catch (\Throwable $syncEx) {
                Log::warning("MejortorrentImporter: No se pudieron sincronizar temporadas de {$series->title}: {$syncEx->getMessage()}");
            }
        }

        // 4. Procesar y descargar el torrent de cada episodio
        $episodesScraped = $data['episodes'] ?? [];
        $seasonsFound = [];

        foreach ($episodesScraped as $ep) {
            $seasonNum = $ep['season_number'];
            $epNum = $ep['episode_number'];
            $seasonsFound[$seasonNum] = true;

            $season = Season::firstOrCreate(
                [
                    'series_id' => $series->id,
                    'season_number' => $seasonNum,
                ],
                [
                    'name' => "Temporada {$seasonNum}",
                ]
            );

            $episode = Episode::firstOrCreate(
                [
                    'season_id' => $season->id,
                    'episode_number' => $epNum,
                ],
                [
                    'series_id' => $series->id,
                    'name' => "Capítulo {$ep['code']}",
                    'air_date' => $ep['date'],
                ]
            );

            $quality = $this->normalizer->normalizeQuality($ep['quality']);
            $this->ensureQuality($quality);

            if ($episode->torrents()->where('quality', $quality)->exists()) {
                continue;
            }

            // Resolver PoW y descargar el .torrent del episodio
            try {
                $challenge = $this->client->requestPowChallenge($ep['content_id'], $ep['tabla'], $url);
                if ($challenge) {
                    $nonce = $this->client->solvePoW($challenge, 3);
                    $downloadUrl = $this->client->validatePow($challenge, $nonce, $ep['content_id'], $url);

                    if ($downloadUrl) {
                        $torrentBinary = $this->client->downloadBinary($downloadUrl, $url);
                        if ($torrentBinary && strlen($torrentBinary) > 100) {
                            $epTitle = "{$series->title} - {$ep['code']}";
                            $torrentInfo = $this->torrentStorage->storeTorrent(
                                $torrentBinary,
                                $epTitle,
                                $quality,
                                $downloadUrl
                            );

                            if ($torrentInfo) {
                                $existingByHash = ! empty($torrentInfo['info_hash'])
                                    ? Torrent::where('info_hash', $torrentInfo['info_hash'])->first()
                                    : null;

                                if ($existingByHash) {
                                    $existingByHash->update([
                                        'torrent_file_path' => $torrentInfo['path'],
                                        'magnet_link' => $torrentInfo['magnet_link'],
                                        'file_size' => $torrentInfo['file_size'],
                                        'file_size_bytes' => $torrentInfo['file_size_bytes'],
                                        'audio_languages' => $this->normalizer->normalizeAudioLanguages(['Castellano']),
                                        'is_verified' => true,
                                    ]);
                                } else {
                                    Torrent::updateOrCreate(
                                        [
                                            'episode_id' => $episode->id,
                                            'quality' => $quality,
                                        ],
                                        [
                                            'series_id' => $series->id,
                                            'season_id' => $season->id,
                                            'torrent_file_path' => $torrentInfo['path'],
                                            'magnet_link' => $torrentInfo['magnet_link'],
                                            'info_hash' => $torrentInfo['info_hash'],
                                            'file_size' => $torrentInfo['file_size'],
                                            'file_size_bytes' => $torrentInfo['file_size_bytes'],
                                            'audio_languages' => $this->normalizer->normalizeAudioLanguages(['Castellano']),
                                            'is_verified' => true,
                                        ]
                                    );
                                }
                            }
                        }
                    }
                }
            } catch (\Throwable $epEx) {
                Log::warning("MejortorrentImporter: Error descargando episodio {$ep['code']} para {$series->title}: {$epEx->getMessage()}");
            }
        }

        // Actualizar contadores en Serie
        $wasExisting = $series->exists;
        $series->number_of_seasons = count($seasonsFound) ?: 1;
        $series->number_of_episodes = Episode::where('series_id', $series->id)->count();
        $series->save();

        if ($wasExisting) {
            $series->touch();
        }

        if (preg_match('/\/(?:serie|documental)\/(\d+)/i', $url, $seriesIdMatch)) {
            $this->recordImportedSource('series', (int) $seriesIdMatch[1], (int) $series->id);
        }

        if ($series->ai_enriched_at === null && app(DeepSeekService::class)->shouldAutoEnrich()) {
            EnrichMediaWithAiJob::dispatch('series', $series->id);
        }

        return $series;
    }

    /**
     * Garantiza que la calidad exista en el catálogo antes de guardar el torrent.
     */
    protected function ensureQuality(string $quality): void
    {
        Quality::firstOrCreate(['name' => $quality], MediaNormalizer::qualityAttributes($quality));
    }

    /**
     * Obtiene el catálogo en vivo de películas anotado con el estado de la BD local.
     *
     * @return array{items: array<int, array>, pagination: array, quality: string}
     */
    public function getMoviesCatalog(int $page = 1, bool $annotate = true, string $quality = 'all'): array
    {
        $html = $this->client->getMoviesCatalogHtml($page, $quality);
        if (! $html) {
            return [
                'items' => [],
                'pagination' => ['current_page' => $page, 'has_next' => false, 'has_prev' => false, 'pages' => [1]],
                'quality' => $quality,
            ];
        }

        $cards = $this->parser->parseMovieCards($html, $this->client->getBaseUrl());
        $pagination = $this->parser->parsePagination($html, $page);

        // Si la página tiene 30 películas y hay siguiente página, agregar 6 más para completar 36 (4 filas de 9 columnas)
        if (count($cards) < 36 && ! empty($pagination['has_next'])) {
            $needed = 36 - count($cards);
            $nextHtml = $this->client->getMoviesCatalogHtml($page + 1, $quality);
            if ($nextHtml) {
                $nextCards = $this->parser->parseMovieCards($nextHtml, $this->client->getBaseUrl());
                $existingIds = array_column($cards, 'id');
                $uniqueNextCards = array_filter($nextCards, fn ($c) => ! in_array($c['id'], $existingIds, true));
                $cards = array_merge($cards, array_slice($uniqueNextCards, 0, $needed));
            }
        }

        $items = $annotate ? $this->annotateMovieCards($cards, $quality) : $cards;

        return [
            'items' => $items,
            'pagination' => $pagination,
            'quality' => $quality,
        ];
    }

    /**
     * Anota las tarjetas de películas con información de la base de datos local.
     */
    protected function annotateMovieCards(array $cards, string $catalogQuality = 'all'): array
    {
        if (empty($cards)) {
            return [];
        }

        $requiredQuality = match ($catalogQuality) {
            '4k' => '2160p 4K',
            'hd' => '1080p',
            default => null,
        };

        $sourceMap = $this->importedSourceMap('movie');
        $mappedMovieIds = [];
        foreach ($cards as $card) {
            $cardId = (int) ($card['id'] ?? 0);
            if ($cardId > 0 && isset($sourceMap[$cardId])) {
                $mappedMovieIds[] = $sourceMap[$cardId];
            }
        }

        $validMappedMovies = ! empty($mappedMovieIds)
            ? Movie::query()
                ->with('torrents:id,movie_id,quality')
                ->whereIn('id', array_values(array_unique($mappedMovieIds)))
                ->get(['id'])
                ->keyBy('id')
            : collect();

        $slugs = array_values(array_unique(array_filter(array_map(
            fn (array $card): string => $this->normalizeMatchSlug((string) ($card['slug'] ?? '')),
            $cards
        ))));
        $rawSlugs = array_values(array_unique(array_filter(array_column($cards, 'slug'))));
        $titles = array_values(array_unique(array_filter(array_column($cards, 'title'))));

        $candidates = Movie::query()
            ->with('torrents:id,movie_id,quality')
            ->where(function ($query) use ($slugs, $rawSlugs, $titles): void {
                foreach (array_unique(array_merge($rawSlugs, $slugs)) as $slug) {
                    $query->orWhere('slug', $slug)
                        ->orWhere('slug', 'like', $slug.'-%');
                }
                if (! empty($titles)) {
                    $query->orWhereIn('title', $titles)
                        ->orWhereIn('original_title', $titles);
                }
            })
            ->get(['id', 'slug', 'title', 'original_title']);

        $existingBySlug = [];
        $existingByTitle = [];

        foreach ($candidates as $movie) {
            $existingBySlug[$movie->slug] = $movie;
            $existingBySlug[$this->normalizeMatchSlug($movie->slug)] ??= $movie;

            $titleSlug = Str::slug((string) $movie->title);
            if ($titleSlug !== '') {
                $existingBySlug[$titleSlug] ??= $movie;
                $existingBySlug[$this->normalizeMatchSlug($titleSlug)] ??= $movie;
                $existingByTitle[mb_strtolower((string) $movie->title)] ??= $movie;
            }

            if (! empty($movie->original_title)) {
                $origSlug = Str::slug((string) $movie->original_title);
                if ($origSlug !== '') {
                    $existingBySlug[$origSlug] ??= $movie;
                    $existingBySlug[$this->normalizeMatchSlug($origSlug)] ??= $movie;
                }
                $existingByTitle[mb_strtolower((string) $movie->original_title)] ??= $movie;
            }
        }

        $results = [];
        foreach ($cards as $card) {
            if ($catalogQuality === '4k') {
                $card['quality'] = '2160p 4K';
            }

            $cardId = (int) ($card['id'] ?? 0);
            $mappedId = $cardId > 0 ? ($sourceMap[$cardId] ?? null) : null;
            $existing = ($mappedId !== null ? $validMappedMovies->get($mappedId) : null);

            if (! $existing) {
                $rawSlug = (string) ($card['slug'] ?? '');
                $normalizedSlug = $this->normalizeMatchSlug($rawSlug);
                $normalizedTitle = mb_strtolower((string) ($card['title'] ?? ''));

                $existing = $existingBySlug[$rawSlug]
                    ?? $existingBySlug[$normalizedSlug]
                    ?? $existingByTitle[$normalizedTitle]
                    ?? null;
            }

            $isImported = (bool) $existing;
            if ($existing && $requiredQuality !== null) {
                $isImported = $existing->torrents->contains(
                    fn (Torrent $t): bool => $t->quality === $requiredQuality
                );
            }

            $card['is_imported'] = $isImported;
            $card['existing_id'] = $isImported ? $existing?->id : null;
            $results[] = $card;
        }

        return $results;
    }

    /**
     * Obtiene el catálogo en vivo de series anotado con el estado de la BD local.
     *
     * @return array{items: array<int, array>, pagination: array, quality: string}
     */
    public function getSeriesCatalog(int $page = 1, bool $annotate = true, string $quality = 'all'): array
    {
        $html = $this->client->getSeriesCatalogHtml($page, $quality);
        if (! $html) {
            return [
                'items' => [],
                'pagination' => ['current_page' => $page, 'has_next' => false, 'has_prev' => false],
                'quality' => $quality,
            ];
        }

        $cards = $this->parser->parseSeriesCards($html, $this->client->getBaseUrl());
        $pagination = $this->parser->parsePagination($html, $page);

        // Si la página tiene menos de 36 series y hay siguiente página, completar hasta 36
        if (count($cards) < 36 && ! empty($pagination['has_next'])) {
            $needed = 36 - count($cards);
            $nextHtml = $this->client->getSeriesCatalogHtml($page + 1, $quality);
            if ($nextHtml) {
                $nextCards = $this->parser->parseSeriesCards($nextHtml, $this->client->getBaseUrl());
                $existingUrls = array_column($cards, 'url');
                $uniqueNextCards = array_filter($nextCards, fn ($c) => ! in_array($c['url'], $existingUrls, true));
                $cards = array_merge($cards, array_slice($uniqueNextCards, 0, $needed));
            }
        }

        $items = $annotate ? $this->annotateSeriesCards($cards) : $cards;

        return [
            'items' => $items,
            'pagination' => $pagination,
            'quality' => $quality,
        ];
    }

    /**
     * Obtiene el catálogo en vivo de documentales anotado con el estado de la BD local.
     *
     * @return array{items: array<int, array>, pagination: array, quality: string}
     */
    public function getDocumentalesCatalog(int $page = 1, bool $annotate = true): array
    {
        $html = $this->client->getDocumentalesCatalogHtml($page);
        if (! $html) {
            return [
                'items' => [],
                'pagination' => ['current_page' => $page, 'has_next' => false, 'has_prev' => false],
                'quality' => 'all',
            ];
        }

        $cards = $this->parser->parseDocumentalesCards($html, $this->client->getBaseUrl());
        $pagination = $this->parser->parsePagination($html, $page);

        if (count($cards) < 36 && ! empty($pagination['has_next'])) {
            $needed = 36 - count($cards);
            $nextHtml = $this->client->getDocumentalesCatalogHtml($page + 1);
            if ($nextHtml) {
                $nextCards = $this->parser->parseDocumentalesCards($nextHtml, $this->client->getBaseUrl());
                $existingUrls = array_column($cards, 'url');
                $uniqueNextCards = array_filter($nextCards, fn ($c) => ! in_array($c['url'], $existingUrls, true));
                $cards = array_merge($cards, array_slice($uniqueNextCards, 0, $needed));
            }
        }

        $items = $annotate ? $this->annotateSeriesCards($cards) : $cards;

        return [
            'items' => $items,
            'pagination' => $pagination,
            'quality' => 'all',
        ];
    }

    /**
     * Anota las tarjetas de series con información de la base de datos local.
     */
    protected function annotateSeriesCards(array $cards): array
    {
        if (empty($cards)) {
            return [];
        }

        $sourceMap = $this->importedSourceMap('series');
        $mappedSeriesIds = [];
        foreach ($cards as $card) {
            $cardId = (int) ($card['id'] ?? 0);
            if ($cardId > 0 && isset($sourceMap[$cardId])) {
                $mappedSeriesIds[] = $sourceMap[$cardId];
            }
        }

        $mappedSeries = ! empty($mappedSeriesIds)
            ? Series::withCount('episodes')->whereIn('id', array_values(array_unique($mappedSeriesIds)))->get(['id', 'slug', 'title'])->keyBy('id')
            : collect();

        $titles = array_values(array_filter(array_column($cards, 'title')));
        $slugs = array_values(array_unique(array_filter(array_map(
            fn (array $card): string => $this->normalizeMatchSlug((string) ($card['slug'] ?? '')),
            $cards
        ))));

        $existingSeries = Series::withCount('episodes')
            ->where(function ($q) use ($titles, $slugs): void {
                foreach ($titles as $t) {
                    $q->orWhere('title', 'LIKE', '%'.$t.'%')
                        ->orWhere('original_title', 'LIKE', '%'.$t.'%');
                }
                foreach ($slugs as $slug) {
                    $q->orWhere('slug', $slug)
                        ->orWhere('slug', 'like', $slug.'-%');
                }
            })
            ->get(['id', 'slug', 'title', 'original_title']);

        $results = [];
        foreach ($cards as $card) {
            $cardId = (int) ($card['id'] ?? 0);
            $mappedId = $cardId > 0 ? ($sourceMap[$cardId] ?? null) : null;
            $existing = $mappedId ? $mappedSeries->get($mappedId) : null;

            if (! $existing) {
                $cardSlug = $this->normalizeMatchSlug((string) ($card['slug'] ?? ''));
                $cardTitlePrefix = strtolower(substr((string) ($card['title'] ?? ''), 0, 15));

                $existing = $existingSeries->first(function (Series $s) use ($cardSlug, $cardTitlePrefix): bool {
                    if ($cardSlug !== '' && $this->normalizeMatchSlug((string) $s->slug) === $cardSlug) {
                        return true;
                    }

                    if ($cardTitlePrefix !== '' && str_contains(strtolower($s->title), $cardTitlePrefix)) {
                        return true;
                    }

                    return ! empty($s->original_title)
                        && $cardTitlePrefix !== ''
                        && str_contains(strtolower($s->original_title), $cardTitlePrefix);
                });
            }

            $results[] = array_merge($card, [
                'is_imported' => (bool) $existing,
                'existing_id' => $existing?->id,
                'existing_slug' => $existing?->slug,
                'episodes_count' => $existing?->episodes_count ?? 0,
            ]);
        }

        return $results;
    }

    /**
     * Sincroniza automáticamente películas nuevas (página 1) y continúa con páginas anteriores si faltan para completar el límite.
     *
     * @return array{imported: int}
     */
    public function syncLatestMovies(int $limit = 6, string $quality = 'all'): array
    {
        $imported = $this->syncCatalogPages(
            limit: $limit,
            cursorKey: "scraper_backlog_page:movies:{$quality}",
            fetchPage: fn (int $page): array => $this->getMoviesCatalog($page, true, $quality),
            importCard: function (array $card) use ($quality): bool {
                $beforeTorrents = ! empty($card['existing_id'])
                    ? Torrent::where('movie_id', $card['existing_id'])->count()
                    : 0;
                $movie = $this->importMovieByUrl($card['url'], true);

                if (! $movie) {
                    return false;
                }

                if ($movie->wasRecentlyCreated) {
                    return true;
                }

                return $quality !== 'all' && $movie->torrents()->count() > $beforeTorrents;
            },
        );

        return ['imported' => $imported];
    }

    /**
     * Sincroniza automáticamente series nuevas (página 1) y continúa con páginas anteriores si faltan para completar el límite.
     *
     * @return array{imported: int}
     */
    public function syncLatestSeries(int $limit = 4, string $quality = 'all'): array
    {
        $imported = $this->syncCatalogPages(
            limit: $limit,
            cursorKey: "scraper_backlog_page:series:{$quality}",
            fetchPage: fn (int $page): array => $this->getSeriesCatalog($page, true, $quality),
            importCard: function (array $card): bool {
                $series = $this->importSeriesByUrl($card['url'], true);

                return $series !== null && $series->wasRecentlyCreated;
            },
        );

        return ['imported' => $imported];
    }

    /**
     * Revisa siempre la página 1 para novedades y, si no alcanza el límite, avanza por páginas anteriores guardando un cursor.
     *
     * @param  callable(int): array<string, mixed>  $fetchPage
     * @param  callable(array<string, mixed>): bool  $importCard
     */
    protected function syncCatalogPages(int $limit, string $cursorKey, callable $fetchPage, callable $importCard, int $maxPagesToScan = 8): int
    {
        if ($limit <= 0) {
            return 0;
        }

        $this->client->resetCaptchaFlag();
        $imported = 0;
        $scanned = 0;

        // 1. Siempre revisar página 1 primero para capturar novedades recientes
        $firstCatalog = $fetchPage(1);
        $scanned++;
        $imported += $this->importUnimportedCards($firstCatalog['items'] ?? [], $limit - $imported, $importCard);

        if ($this->client->wasCaptchaRequired() || $imported >= $limit || empty($firstCatalog['pagination']['has_next'])) {
            return $imported;
        }

        // 2. Si faltan títulos para completar el límite, continuar desde la última página de backlog
        $page = max(2, (int) Cache::get($cursorKey, 2));

        while ($imported < $limit && $scanned < $maxPagesToScan) {
            $catalog = $fetchPage($page);
            $scanned++;
            $items = $catalog['items'] ?? [];

            if (empty($items)) {
                Cache::put($cursorKey, 2, now()->addDays(7));
                break;
            }

            $imported += $this->importUnimportedCards($items, $limit - $imported, $importCard);

            $hasNext = ! empty($catalog['pagination']['has_next']);
            $nextPage = $hasNext ? $page + 1 : 2;
            Cache::put($cursorKey, $nextPage, now()->addDays(7));

            if (! $hasNext || $this->client->wasCaptchaRequired()) {
                break;
            }

            $page = $nextPage;
        }

        return $imported;
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @param  callable(array<string, mixed>): bool  $importCard
     */
    private function importUnimportedCards(array $items, int $remaining, callable $importCard): int
    {
        $imported = 0;

        foreach ($items as $card) {
            if ($imported >= $remaining) {
                break;
            }

            if (! empty($card['is_imported'])) {
                continue;
            }

            if ($importCard($card)) {
                $imported++;
            }

            if ($this->client->wasCaptchaRequired()) {
                break;
            }
        }

        return $imported;
    }

    /**
     * Evita colisiones de clave única (tmdb_id, imdb_id, slug) con otros registros o eliminados.
     *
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
                Log::warning("MejortorrentImporter: {$column} ({$model->{$column}}) ya pertenece a otro registro; se omite para evitar duplicado.");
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

    /**
     * Busca si una URL de MejorTorrent ya fue importada (por ID de origen o slug normalizado).
     */
    public function findExistingBySourceUrl(string $url, string $type, string $quality = 'all'): Movie|Series|null
    {
        $modelClass = $type === 'series' ? Series::class : Movie::class;
        $requiredQuality = $type === 'movie'
            ? match ($quality) {
                '4k' => '2160p 4K',
                'hd' => '1080p',
                default => null,
            }
        : null;

        if (preg_match('/\/(?:pelicula|serie|documental)\/(\d+)/i', $url, $idMatch)) {
            $sourceId = (int) $idMatch[1];
            $map = $this->importedSourceMap($type === 'series' ? 'series' : 'movie');
            if (isset($map[$sourceId])) {
                $found = $modelClass::query()->find($map[$sourceId], ['id', 'title', 'slug']);
                if ($found) {
                    if ($requiredQuality !== null && $found instanceof Movie && ! $found->torrents()->where('quality', $requiredQuality)->exists()) {
                        return null;
                    }

                    return $found;
                }
            }
        }

        // Si la URL viene de 4K (-4K) o la película existente no tiene esa calidad aún, permitir importar la nueva calidad
        if ($type === 'movie' && preg_match('/-(?:4K|UHD|2160p)$/i', (string) parse_url($url, PHP_URL_PATH))) {
            $pathSlug = $this->normalizeMatchSlug(Str::slug(urldecode((string) basename((string) parse_url($url, PHP_URL_PATH)))));
            if ($pathSlug !== '') {
                $candidate = Movie::query()
                    ->with('torrents:id,movie_id,quality')
                    ->where(function ($q) use ($pathSlug): void {
                        $q->where('slug', $pathSlug)->orWhere('slug', 'like', $pathSlug.'-%');
                    })
                    ->first(['id', 'title', 'slug']);

                if ($candidate && ! $candidate->torrents->contains(fn (Torrent $t): bool => $t->quality === '2160p 4K')) {
                    return null;
                }
            }
        }

        $path = trim((string) parse_url($url, PHP_URL_PATH), '/');
        if ($path === '') {
            return null;
        }

        $segments = explode('/', $path);
        $rawSegment = urldecode((string) end($segments));
        $slug = Str::slug($rawSegment);

        if ($slug === '') {
            return null;
        }

        $normalizedSlug = $this->normalizeMatchSlug($slug);
        $titleGuess = trim(str_replace('-', ' ', $rawSegment));

        $found = $modelClass::query()
            ->where(function ($query) use ($slug, $normalizedSlug, $titleGuess): void {
                $query->where('slug', $slug)
                    ->orWhere('slug', 'like', $slug.'-%')
                    ->orWhere('title', $titleGuess)
                    ->orWhere('original_title', $titleGuess);

                if ($normalizedSlug !== '' && $normalizedSlug !== $slug) {
                    $query->orWhere('slug', $normalizedSlug)
                        ->orWhere('slug', 'like', $normalizedSlug.'-%');
                }
            })
            ->first(['id', 'title', 'slug']);

        if ($found && $requiredQuality !== null && $found instanceof Movie && ! $found->torrents()->where('quality', $requiredQuality)->exists()) {
            return null;
        }

        return $found;
    }

    protected function recordImportedSource(string $type, ?int $sourceId, int $localId): void
    {
        if (! $sourceId || $sourceId <= 0 || $localId <= 0) {
            return;
        }

        $key = $type === 'series' ? 'scraper_imported_series_map' : 'scraper_imported_movie_map';
        $map = $this->importedSourceMap($type);
        $map[$sourceId] = $localId;

        Setting::updateOrCreate(
            ['key' => $key],
            ['value' => json_encode($map)]
        );
    }

    /**
     * @return array<int, int>
     */
    protected function importedSourceMap(string $type): array
    {
        $key = $type === 'series' ? 'scraper_imported_series_map' : 'scraper_imported_movie_map';
        $raw = Setting::query()->where('key', $key)->value('value');

        if (! is_string($raw) || $raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);
        if (! is_array($decoded)) {
            return [];
        }

        $result = [];
        foreach ($decoded as $sourceId => $localId) {
            $sid = (int) $sourceId;
            $lid = (int) $localId;
            if ($sid > 0 && $lid > 0) {
                $result[$sid] = $lid;
            }
        }

        return $result;
    }

    protected function normalizeMatchSlug(string $slug): string
    {
        $normalized = strtolower(trim($slug));
        if ($normalized === '') {
            return '';
        }

        // Quitar año + sufijo aleatorio de 4 chars (ej. -2025-a1b2), año (ej. -2025) y etiquetas de calidad al final
        $normalized = (string) preg_replace('/-\d{4}-[a-z0-9]{4}$/i', '', $normalized);

        return (string) preg_replace(
            '/(?:-(?:4k|uhd|2160p|1080p|720p|bluray|microhd|dvdrip|hdrip|bdrip|screener|web-dl|hdr|\d{4}))+$/i',
            '',
            $normalized
        );
    }
}
