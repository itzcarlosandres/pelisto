<?php

namespace Tests\Feature;

use App\Models\Franchise;
use App\Models\Movie;
use App\Services\SettingsService;
use App\Services\TmdbImporterService;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class FranchiseAutomationTest extends TestCase
{
    use RefreshDatabase;

    public function test_tmdb_importer_automatically_creates_and_links_movie_collection(): void
    {
        Cache::flush();
        app(SettingsService::class)->set('tmdb_api_key', 'test-key-123');

        Http::fake([
            'https://api.themoviedb.org/3/movie/671*' => Http::response([
                'id' => 671,
                'title' => 'Harry Potter y la piedra filosofal',
                'original_title' => 'Harry Potter and the Philosopher\'s Stone',
                'overview' => 'Un niño huérfano descubre que es mago.',
                'release_date' => '2001-11-16',
                'runtime' => 152,
                'vote_average' => 7.9,
                'genres' => [],
                'belongs_to_collection' => [
                    'id' => 1241,
                    'name' => 'Harry Potter - Colección',
                    'poster_path' => null,
                    'backdrop_path' => null,
                ],
                'videos' => ['results' => []],
                'credits' => ['cast' => [], 'crew' => []],
                'external_ids' => ['imdb_id' => 'tt0241527'],
            ]),
            'https://api.themoviedb.org/3/movie/672*' => Http::response([
                'id' => 672,
                'title' => 'Harry Potter y la cámara secreta',
                'original_title' => 'Harry Potter and the Chamber of Secrets',
                'overview' => 'Segundo año en Hogwarts.',
                'release_date' => '2002-11-15',
                'runtime' => 161,
                'vote_average' => 7.7,
                'genres' => [],
                'belongs_to_collection' => [
                    'id' => 1241,
                    'name' => 'Harry Potter - Colección',
                    'poster_path' => null,
                    'backdrop_path' => null,
                ],
                'videos' => ['results' => []],
                'credits' => ['cast' => [], 'crew' => []],
                'external_ids' => ['imdb_id' => 'tt0295297'],
            ]),
            'https://api.themoviedb.org/3/collection/1241*' => Http::response([
                'id' => 1241,
                'name' => 'Harry Potter - Colección',
                'overview' => 'La saga completa del joven mago.',
                'poster_path' => null,
                'backdrop_path' => null,
            ]),
        ]);

        $importer = app(TmdbImporterService::class);
        $first = $importer->import('movie', 671)['record'];
        $second = $importer->import('movie', 672)['record'];

        $this->assertDatabaseCount('franchises', 1);

        $franchise = Franchise::query()->where('tmdb_id', 1241)->firstOrFail();
        $this->assertSame('Harry Potter - Colección', $franchise->name);
        $this->assertSame('La saga completa del joven mago.', $franchise->overview);
        $this->assertSame($franchise->id, $first->fresh()->franchise_id);
        $this->assertSame($franchise->id, $second->fresh()->franchise_id);

        $first->update(['status' => 'published']);
        $second->update(['status' => 'published']);

        $this->get('/colecciones')
            ->assertOk()
            ->assertSee('Colecciones y Sagas de Películas Completas', false)
            ->assertSee('Harry Potter - Colección')
            ->assertSee('2 películas');

        $this->get('/colecciones/'.$franchise->slug)
            ->assertOk()
            ->assertSee('Harry Potter - Colección — Saga completa (2 películas)', false)
            ->assertSee('"@type":"CollectionPage"', false)
            ->assertSee('Harry Potter y la piedra filosofal')
            ->assertSee('Harry Potter y la cámara secreta')
            ->assertSee('Parte 1')
            ->assertSee('Parte 2');

        $this->get(route('movie.show', $first))
            ->assertOk()
            ->assertSee('Ver saga completa')
            ->assertSee('Harry Potter y la cámara secreta');

        $pagesSitemap = $this->get(route('seo.sitemap.content', ['section' => 'pages']))
            ->assertOk()
            ->streamedContent();
        $this->assertStringContainsString(route('collections.index'), $pagesSitemap);
        $this->assertStringContainsString(route('collections.show', $franchise->slug), $pagesSitemap);
    }

    public function test_franchises_sync_command_backfills_existing_movies(): void
    {
        Cache::flush();
        app(SettingsService::class)->set('tmdb_api_key', 'test-key-123');

        $movie = Movie::factory()->create([
            'title' => 'John Wick',
            'tmdb_id' => 245891,
            'franchise_id' => null,
            'status' => 'published',
        ]);

        Http::fake([
            'https://api.themoviedb.org/3/movie/245891*' => Http::response([
                'id' => 245891,
                'title' => 'John Wick',
                'belongs_to_collection' => [
                    'id' => 404609,
                    'name' => 'John Wick - Colección',
                ],
            ]),
            'https://api.themoviedb.org/3/collection/404609*' => Http::response([
                'id' => 404609,
                'name' => 'John Wick - Colección',
                'overview' => 'Saga de acción protagonizada por Keanu Reeves.',
            ]),
        ]);

        $this->artisan('franchises:sync')
            ->assertExitCode(0);

        $franchise = Franchise::query()->where('tmdb_id', 404609)->first();
        $this->assertNotNull($franchise);
        $this->assertSame($franchise->id, $movie->fresh()->franchise_id);
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    public static function collectionSearchMatches(): array
    {
        return [
            'franchise_name' => ['Matrix', 'The Matrix - Colección', 'Toy Story - Colección'],
            'published_movie_title' => ['Recargada', 'The Matrix - Colección', 'Toy Story - Colección'],
            'published_movie_original_title' => ['The Matrix Reloaded', 'The Matrix - Colección', 'Toy Story - Colección'],
        ];
    }

    #[DataProvider('collectionSearchMatches')]
    public function test_collections_search_matches_franchise_name_or_published_movie_titles(
        string $query,
        string $expectedCollection,
        string $excludedCollection,
    ): void {
        $this->createFranchiseWithMovies('The Matrix - Colección', [
            [
                'title' => 'Matrix Recargada',
                'original_title' => 'The Matrix Reloaded',
                'release_year' => 2003,
            ],
        ]);

        $this->createFranchiseWithMovies('Toy Story - Colección', [
            [
                'title' => 'Toy Story',
                'original_title' => 'Toy Story',
                'release_year' => 1995,
            ],
            [
                'title' => 'Matrix Draft Borrador',
                'original_title' => 'The Matrix Reloaded Draft',
                'release_year' => 1999,
                'status' => 'draft',
            ],
        ]);

        $response = $this->get(route('collections.index', ['q' => $query]));

        $response->assertOk()
            ->assertSee($expectedCollection)
            ->assertDontSee($excludedCollection);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function collectionWildcardAndEmptySearchCases(): array
    {
        return [
            'percent_wildcard_does_not_match_unrelated' => ['%'],
            'underscore_wildcard_does_not_match_unrelated' => ['_'],
            'unmatched_query_renders_empty_state' => ['SagaInexistenteXYZ'],
        ];
    }

    #[DataProvider('collectionWildcardAndEmptySearchCases')]
    public function test_collections_search_escapes_like_wildcards_and_renders_empty_state(string $query): void
    {
        $this->createFranchiseWithMovies('Alien - Colección', [
            ['title' => 'El octavo pasajero', 'original_title' => 'Alien'],
        ]);
        $this->createFranchiseWithMovies('Matrix - Colección', [
            ['title' => 'Matrix', 'original_title' => 'The Matrix'],
        ]);

        $response = $this->get(route('collections.index', ['q' => $query]));

        $response->assertOk()
            ->assertSee('No encontramos colecciones')
            ->assertDontSee('Alien - Colección')
            ->assertDontSee('Matrix - Colección');
    }

    /**
     * @return array<string, array{0: string, 1: list<string>}>
     */
    public static function collectionSortCases(): array
    {
        return [
            'movies_count_descending' => ['movies', ['Gamma Saga', 'Beta Saga', 'Alpha Saga']],
            'recent_release_year_descending' => ['recent', ['Beta Saga', 'Gamma Saga', 'Alpha Saga']],
            'alphabetical_name_ascending' => ['name', ['Alpha Saga', 'Beta Saga', 'Gamma Saga']],
            'invalid_sort_defaults_to_movies' => ['invalid_column', ['Gamma Saga', 'Beta Saga', 'Alpha Saga']],
        ];
    }

    /**
     * @param  list<string>  $expectedOrder
     */
    #[DataProvider('collectionSortCases')]
    public function test_collections_archive_sorts_by_requested_criterion_and_defaults_safely(
        string $sort,
        array $expectedOrder,
    ): void {
        $this->createFranchiseWithMovies('Alpha Saga', [
            ['title' => 'Alpha One', 'release_year' => 2010],
        ]);
        $this->createFranchiseWithMovies('Beta Saga', [
            ['title' => 'Beta One', 'release_year' => 2023],
            ['title' => 'Beta Two', 'release_year' => 2024],
        ]);
        $this->createFranchiseWithMovies('Gamma Saga', [
            ['title' => 'Gamma One', 'release_year' => 2018],
            ['title' => 'Gamma Two', 'release_year' => 2019],
            ['title' => 'Gamma Three', 'release_year' => 2020],
        ]);

        $response = $this->get(route('collections.index', ['sort' => $sort]));

        $response->assertOk();

        $xpath = $this->xpath($response->getContent());
        $nodes = $xpath->query('//div[contains(@class, "collections-grid")]//h2[contains(@class, "collection-card__title")]');
        $actualOrder = [];
        if ($nodes !== false) {
            foreach ($nodes as $node) {
                $actualOrder[] = trim($node->textContent);
            }
        }

        $this->assertSame($expectedOrder, $actualOrder);
    }

    #[TestWith([false], 'zero_movies')]
    #[TestWith([true], 'draft_movie_only')]
    public function test_collection_detail_returns_404_when_franchise_has_no_published_movies(bool $createDraftMovie): void
    {
        $moviesData = $createDraftMovie
            ? [['title' => 'Borrador Oculto', 'status' => 'draft']]
            : [];

        $franchise = $this->createFranchiseWithMovies('Saga Sin Estrenos', $moviesData);

        $this->get(route('collections.show', $franchise->slug))->assertNotFound();
    }

    public function test_collection_detail_renders_telemetry_rating_fallback_chronological_order_and_related_collections(): void
    {
        $franchise = $this->createFranchiseWithMovies('El Padrino - Colección', [
            [
                'title' => 'El Padrino II',
                'release_year' => 1974,
                'duration_minutes' => 202,
                'imdb_rating' => 0.0,
                'rating_tmdb' => 8.6,
            ],
            [
                'title' => 'El Padrino',
                'release_year' => 1972,
                'duration_minutes' => 175,
                'imdb_rating' => 0.0,
                'rating_tmdb' => 9.0,
            ],
        ], [
            'overview' => 'Crónica de la familia Corleone a lo largo de décadas.',
        ]);

        $this->createFranchiseWithMovies('Indiana Jones - Colección', [
            [
                'title' => 'En busca del arca perdida',
                'release_year' => 1981,
            ],
        ]);

        $response = $this->get(route('collections.show', $franchise->slug));

        $response->assertOk()
            ->assertSee('<title>El Padrino - Colección — Saga completa (2 películas)', false)
            ->assertSee('"@type":"CollectionPage"', false)
            ->assertSee('2 películas')
            ->assertSee('1972 – 1974')
            ->assertSee('6 h 17 min')
            ->assertSee('8.8')
            ->assertSee('Más colecciones para descubrir')
            ->assertSee('Indiana Jones - Colección');

        $xpath = $this->xpath($response->getContent());
        $chapters = $xpath->query('//div[contains(@class, "saga-timeline")]//article[contains(@class, "saga-chapter")]');
        $this->assertNotFalse($chapters);
        $this->assertSame(2, $chapters->length);

        $firstChapterText = $chapters->item(0)?->textContent ?? '';
        $secondChapterText = $chapters->item(1)?->textContent ?? '';

        $this->assertStringContainsString('Parte 1', $firstChapterText);
        $this->assertStringContainsString('El Padrino', $firstChapterText);
        $this->assertStringNotContainsString('El Padrino II', $firstChapterText);

        $this->assertStringContainsString('Parte 2', $secondChapterText);
        $this->assertStringContainsString('El Padrino II', $secondChapterText);
    }

    /**
     * @param  list<array<string, mixed>>  $moviesData
     * @param  array<string, mixed>  $franchiseAttributes
     */
    private function createFranchiseWithMovies(
        string $name,
        array $moviesData,
        array $franchiseAttributes = [],
    ): Franchise {
        $franchise = Franchise::create(array_merge([
            'name' => $name,
            'overview' => "Resumen de {$name}.",
        ], $franchiseAttributes));

        foreach ($moviesData as $movieAttributes) {
            Movie::factory()->create(array_merge([
                'franchise_id' => $franchise->id,
                'status' => 'published',
            ], $movieAttributes));
        }

        return $franchise;
    }

    private function xpath(string $html): DOMXPath
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return new DOMXPath($document);
    }
}
