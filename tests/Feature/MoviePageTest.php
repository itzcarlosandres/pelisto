<?php

namespace Tests\Feature;

use App\Models\Movie;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MoviePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_home_page_lists_published_movies(): void
    {
        $movie = Movie::factory()->create(['title' => 'Pelicula Visible']);

        $this->get('/')
            ->assertOk()
            ->assertSee($movie->title);
    }

    public function test_draft_movies_are_not_listed_on_the_home_page(): void
    {
        $movie = Movie::factory()->draft()->create(['title' => 'Pelicula Oculta']);

        $this->get('/')
            ->assertOk()
            ->assertDontSee($movie->title);
    }

    public function test_home_exposes_published_posters_to_the_discovery_picker(): void
    {
        $movie = Movie::factory()->create([
            'title' => 'Pelicula para descubrir',
            'poster_path' => '/poster-visible.jpg',
        ]);
        $draft = Movie::factory()->draft()->create([
            'title' => 'Borrador para descubrir',
            'poster_path' => '/poster-borrador.jpg',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertViewHas('discoveryTitles', fn ($titles): bool => $titles->contains(fn (array $title): bool => $title['title'] === $movie->title)
                && ! $titles->contains(fn (array $title): bool => $title['title'] === $draft->title));
    }

    public function test_the_catalog_shows_movies_and_filters_by_genre(): void
    {
        $movie = Movie::factory()->create(['title' => 'Pelicula de Accion']);
        $genre = $movie->genres()->create(['name' => 'Accion', 'slug' => 'accion']);

        $this->get('/peliculas')
            ->assertOk()
            ->assertSee($movie->title);

        $this->get('/peliculas?genre='.$genre->slug)
            ->assertOk()
            ->assertSee($movie->title);

        $this->get('/peliculas?genre=inexistente')
            ->assertOk()
            ->assertDontSee($movie->title);
    }

    public function test_the_catalog_searches_movies_by_title(): void
    {
        $movie = Movie::factory()->create(['title' => 'Dune Parte Dos']);
        Movie::factory()->create(['title' => 'Inception']);

        $this->get('/peliculas?q=Dune')
            ->assertOk()
            ->assertSee($movie->title)
            ->assertDontSee('Inception');
    }

    public function test_the_movie_detail_page_renders_metadata_and_structured_data(): void
    {
        $movie = Movie::factory()->create([
            'title' => 'Pelicula Detallada',
            'imdb_id' => 'tt1234567',
            'imdb_rating' => 8.4,
        ]);

        $response = $this->get('/pelicula/'.$movie->slug);

        $response->assertOk()
            ->assertSee($movie->title)
            ->assertSee('tt1234567')
            ->assertSee('application/ld+json', false)
            ->assertSee('schema.org', false);
    }

    public function test_draft_movies_return_not_found_on_the_detail_page(): void
    {
        $movie = Movie::factory()->draft()->create();

        $this->get('/pelicula/'.$movie->slug)->assertNotFound();
    }

    public function test_the_search_endpoint_returns_matching_movies(): void
    {
        $movie = Movie::factory()->create(['title' => 'Pelicula Buscable']);

        $this->getJson('/buscar?q=Buscable')
            ->assertOk()
            ->assertJsonFragment(['title' => 'Pelicula Buscable']);
    }

    public function test_tracking_a_torrent_increments_the_download_counter(): void
    {
        $movie = Movie::factory()->create();
        $torrent = $movie->torrents()->create([
            'quality' => '1080p',
            'info_hash' => bin2hex(random_bytes(20)),
        ]);

        $this->postJson("/torrents/{$torrent->id}/track")
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertDatabaseHas('torrents', [
            'id' => $torrent->id,
            'downloads_count' => 1,
        ]);
    }

    public function test_reporting_a_torrent_creates_a_pending_report(): void
    {
        $movie = Movie::factory()->create();
        $torrent = $movie->torrents()->create([
            'quality' => '1080p',
            'info_hash' => bin2hex(random_bytes(20)),
        ]);

        $this->postJson("/torrents/{$torrent->id}/report", [
            'reason' => 'dead_link',
            'comment' => 'El enlace no funciona',
        ])->assertOk()->assertJson(['ok' => true]);

        $this->assertDatabaseHas('reports', [
            'torrent_id' => $torrent->id,
            'reason' => 'dead_link',
            'status' => 'pending',
        ]);
    }

    public function test_reporting_rejects_invalid_reasons(): void
    {
        $movie = Movie::factory()->create();
        $torrent = $movie->torrents()->create([
            'quality' => '1080p',
            'info_hash' => bin2hex(random_bytes(20)),
        ]);

        $this->postJson("/torrents/{$torrent->id}/report", ['reason' => 'inventado'])
            ->assertStatus(422);

        $this->assertDatabaseCount('reports', 0);
    }
}
