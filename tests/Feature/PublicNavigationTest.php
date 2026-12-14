<?php

namespace Tests\Feature;

use App\Models\Genre;
use App\Models\Movie;
use App\Models\Quality;
use App\Models\Series;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class PublicNavigationTest extends TestCase
{
    use RefreshDatabase;

    private function document(string $html): DOMXPath
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML($html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return new DOMXPath($document);
    }

    public function test_home_navigation_hides_admin_and_sitemap_from_public_header_and_footer(): void
    {
        Movie::factory()->create();
        $response = $this->get('/')->assertOk();
        $document = $this->document($response->getContent());

        $this->assertSame(0, $document->query('//header//a[@href="'.url('/admin').'"]')->length);
        $this->assertSame(0, $document->query('//footer//a[@href="'.url('/admin').'"]')->length);
        $this->assertSame(0, $document->query('//footer//a[@href="'.route('seo.sitemap').'"]')->length);
        $this->assertSame('Descubrir', trim($document->query('//nav[@aria-label="Navegación principal"]/a[@aria-current="page"]')->item(0)->textContent));
        $response->assertSee('id="site-mobile-navigation"', false)->assertSee('id="nav-genres"', false)->assertSee('id="nav-qualities"', false);
        $response->assertSee('<title>'.config('site.home_title').'</title>', false);
    }

    public function test_genres_link_to_both_catalogs_and_escape_names(): void
    {
        Genre::create(['name' => '<Drama & misterio>', 'slug' => 'drama-misterio']);

        $this->get('/')->assertOk()->assertSee('&lt;Drama &amp; misterio&gt;', false)->assertSee('data-movies="'.route('movies.index', ['genre' => 'drama-misterio']).'"', false)->assertSee('data-series="'.route('series.index', ['genre' => 'drama-misterio']).'"', false)->assertDontSee('<Drama & misterio>', false);
    }

    public function test_only_active_qualities_are_listed_in_admin_defined_order(): void
    {
        Quality::create(['name' => 'Segunda calidad', 'sort_order' => 20, 'is_active' => true]);
        Quality::create(['name' => 'Primera calidad', 'sort_order' => 10, 'is_active' => true]);
        Quality::create(['name' => 'Calidad retirada', 'sort_order' => 0, 'is_active' => false]);

        $this->get('/')->assertOk()->assertSeeInOrder(['Primera calidad', 'Segunda calidad'])->assertDontSee('Calidad retirada')->assertSee('data-series="'.route('series.index', ['quality' => 'Primera calidad']).'"', false);
    }

    public function test_empty_navigation_filters_have_explanations_and_catalog_links(): void
    {
        Genre::query()->delete();
        Quality::query()->delete();

        $this->get('/')->assertOk()->assertSee('Todavía no hay géneros disponibles.')->assertSee('Todavía no hay calidades disponibles.')->assertSee('Ver catálogo completo');
    }

    #[TestWith(['movies.index'])]
    #[TestWith(['movie.show'])]
    #[TestWith(['downloads.movie'])]
    public function test_movie_pages_keep_the_movie_catalog_active(string $route): void
    {
        $movie = Movie::factory()->create();

        $response = $this->get(route($route, $route === 'movies.index' ? [] : $movie))->assertOk();
        $document = $this->document($response->getContent());

        $this->assertSame('Películas', trim($document->query('//nav[@aria-label="Navegación principal"]/a[@aria-current="page"]')->item(0)->textContent));
    }

    #[TestWith(['series.index'])]
    #[TestWith(['series.show'])]
    #[TestWith(['downloads.series'])]
    public function test_series_pages_keep_the_series_catalog_and_filter_destination(string $route): void
    {
        $series = Series::create(['title' => 'Serie de prueba', 'slug' => 'serie-prueba', 'status' => 'published']);
        Genre::create(['name' => 'Drama', 'slug' => 'drama']);

        $response = $this->get(route($route, $route === 'series.index' ? [] : $series))->assertOk();
        $document = $this->document($response->getContent());

        $this->assertSame('Series', trim($document->query('//nav[@aria-label="Navegación principal"]/a[@aria-current="page"]')->item(0)->textContent));
        $this->assertSame(route('series.index', ['genre' => 'drama']), $document->query('//div[@id="nav-genres"]//a[@data-series]')->item(0)->getAttribute('href'));
    }
}
