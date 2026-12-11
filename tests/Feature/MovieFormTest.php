<?php

namespace Tests\Feature;

use App\Filament\Resources\Movies\Pages\CreateMovie;
use App\Filament\Resources\Movies\Schemas\MovieForm;
use App\Models\Genre;
use App\Models\Movie;
use App\Models\User;
use App\Services\MovieMetadataService;
use App\Services\TorrentParserService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class MovieFormTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_selecting_a_movie_fills_the_form_fields(): void
    {
        Http::fake([
            'v3-cinemeta.strem.io/*' => Http::response([
                'meta' => [
                    'imdb_id' => 'tt1375666',
                    'moviedb_id' => 27205,
                    'name' => 'Inception',
                    'description' => 'Robar ideas es el golpe perfecto.',
                    'year' => 2010,
                    'runtime' => '148 min',
                    'imdbRating' => 8.8,
                    'genres' => ['Acción', 'Ciencia Ficción'],
                    'cast' => ['Leonardo DiCaprio'],
                    'director' => ['Christopher Nolan'],
                    'trailerStreams' => [['ytId' => 'cdx31ak4KbQ']],
                ],
            ]),
        ]);

        Livewire::test(CreateMovie::class)
            ->fillForm(['search_reference' => 'imdb:tt1375666'])
            ->assertFormSet([
                'title' => 'Inception',
                'synopsis' => 'Robar ideas es el golpe perfecto.',
                'release_year' => 2010,
                'duration_minutes' => 148,
                'imdb_id' => 'tt1375666',
                'tmdb_id' => 27205,
                'imdb_rating' => 8.8,
                'trailer_youtube_id' => 'cdx31ak4KbQ',
                'cast_payload' => json_encode([
                    'cast' => [['name' => 'Leonardo DiCaprio', 'character_name' => null, 'profile_path' => null]],
                    'directors' => [['name' => 'Christopher Nolan', 'profile_path' => null]],
                ]),
            ]);
    }

    public function test_selecting_a_movie_creates_the_genres(): void
    {
        Http::fake([
            'v3-cinemeta.strem.io/*' => Http::response([
                'meta' => [
                    'imdb_id' => 'tt1375666',
                    'name' => 'Inception',
                    'year' => 2010,
                    'runtime' => '148 min',
                    'genres' => ['Acción', 'Ciencia Ficción'],
                    'cast' => ['Leonardo DiCaprio'],
                    'director' => ['Christopher Nolan'],
                ],
            ]),
        ]);

        Livewire::test(CreateMovie::class)
            ->fillForm(['search_reference' => 'imdb:tt1375666']);

        $this->assertDatabaseHas('genres', ['name' => 'Acción']);
        $this->assertDatabaseHas('genres', ['name' => 'Ciencia Ficción']);
    }

    public function test_the_search_only_returns_movies_from_the_configured_sources(): void
    {
        Http::fake([
            'v3.sg.media-imdb.com/*' => Http::response([
                'd' => [
                    ['id' => 'tt1375666', 'l' => 'Inception', 'y' => 2010, 'q' => 'feature'],
                ],
            ]),
        ]);

        $options = app(MovieMetadataService::class)
            ->search('Inception')
            ->mapWithKeys(fn (array $result) => [
                $result['source'].':'.$result['id'] => trim($result['title'].' ('.($result['year'] ?? '?').')').' · '.$result['subtitle'],
            ])
            ->all();

        $this->assertArrayHasKey('imdb:tt1375666', $options);
        $this->assertStringContainsString('Inception', $options['imdb:tt1375666']);
    }

    public function test_genres_are_attached_when_the_movie_is_created(): void
    {
        Http::fake([
            'v3-cinemeta.strem.io/*' => Http::response([
                'meta' => [
                    'imdb_id' => 'tt1375666',
                    'name' => 'Inception',
                    'year' => 2010,
                    'runtime' => '148 min',
                    'genres' => ['Acción'],
                    'cast' => ['Leonardo DiCaprio'],
                    'director' => ['Christopher Nolan'],
                ],
            ]),
        ]);

        Livewire::test(CreateMovie::class)
            ->fillForm([
                'search_reference' => 'imdb:tt1375666',
                'title' => 'Inception',
                'status' => 'published',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $movie = Movie::firstWhere('title', 'Inception');

        $this->assertNotNull($movie);
        $this->assertTrue($movie->genres->contains(fn (Genre $genre) => $genre->name === 'Acción'));
    }

    public function test_movie_can_be_created_with_multiple_torrents(): void
    {
        Livewire::test(CreateMovie::class)
            ->fillForm([
                'title' => 'Interstellar',
                'status' => 'published',
                'torrents' => [
                    [
                        'quality' => '1080p',
                        'codec' => 'x264',
                        'file_size' => '2.5 GB',
                        'magnet_link' => 'magnet:?xt=urn:btih:1111111111111111111111111111111111111111&dn=Interstellar.1080p',
                        'info_hash' => '1111111111111111111111111111111111111111',
                        'is_verified' => true,
                    ],
                    [
                        'quality' => '2160p 4K',
                        'codec' => 'x265 HEVC',
                        'file_size' => '12.4 GB',
                        'magnet_link' => 'magnet:?xt=urn:btih:2222222222222222222222222222222222222222&dn=Interstellar.4K',
                        'info_hash' => '2222222222222222222222222222222222222222',
                        'is_verified' => true,
                    ],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $movie = Movie::firstWhere('title', 'Interstellar');
        $this->assertNotNull($movie);
        $this->assertCount(2, $movie->torrents);

        $this->assertTrue($movie->torrents->contains(fn ($t) => $t->quality === '1080p' && $t->file_size === '2.5 GB'));
        $this->assertTrue($movie->torrents->contains(fn ($t) => $t->quality === '2160p 4K' && $t->file_size === '12.4 GB'));
    }

    public function test_process_uploaded_torrent_extracts_magnet_hash_and_quality(): void
    {
        $parser = new TorrentParserService;
        $info = [
            'name' => 'Gladiator.2000.1080p.x264',
            'length' => 1073741824,
            'piece length' => 262144,
            'pieces' => str_repeat("\x00", 20),
        ];

        $torrentContent = 'd4:info'.$parser->encode($info).'e';
        $tempPath = tempnam(sys_get_temp_dir(), 'gladiator_1080p').'Gladiator.2000.1080p.x264.torrent';
        file_put_contents($tempPath, $torrentContent);

        $stateValues = [];
        $set = function (string $key, $value) use (&$stateValues) {
            $stateValues[$key] = $value;
        };

        MovieForm::processUploadedTorrent($tempPath, $set);

        $this->assertNotEmpty($stateValues['info_hash']);
        $this->assertSame('1 GB', $stateValues['file_size']);
        $this->assertStringStartsWith('magnet:?xt=urn:btih:'.$stateValues['info_hash'], $stateValues['magnet_link']);
        $this->assertSame('1080p', $stateValues['quality']);
        $this->assertSame('x264', $stateValues['codec']);

        @unlink($tempPath);
    }

    public function test_selecting_an_existing_movie_triggers_duplicate_warning(): void
    {
        $existing = Movie::factory()->create([
            'title' => 'Inception',
            'imdb_id' => 'tt1375666',
            'tmdb_id' => 27205,
        ]);

        Http::fake([
            'v3-cinemeta.strem.io/*' => Http::response([
                'meta' => [
                    'imdb_id' => 'tt1375666',
                    'moviedb_id' => 27205,
                    'name' => 'Inception',
                    'description' => 'Robar ideas.',
                    'year' => 2010,
                ],
            ]),
        ]);

        Livewire::test(CreateMovie::class)
            ->fillForm(['search_reference' => 'imdb:tt1375666'])
            ->assertFormSet([
                'existing_movie_id' => $existing->id,
                'existing_movie_title' => 'Inception',
            ])
            ->assertSee('Aviso: Esta película ya existe en el catálogo');
    }

    public function test_cannot_create_movie_with_duplicate_imdb_id(): void
    {
        Movie::factory()->create([
            'title' => 'Pelicula Existente',
            'imdb_id' => 'tt9999999',
            'slug' => 'pelicula-existente',
        ]);

        Livewire::test(CreateMovie::class)
            ->fillForm([
                'title' => 'Otra Pelicula',
                'imdb_id' => 'tt9999999',
                'status' => 'published',
            ])
            ->call('create')
            ->assertHasFormErrors(['imdb_id' => 'unique']);
    }
}
