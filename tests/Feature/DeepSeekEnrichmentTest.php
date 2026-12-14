<?php

namespace Tests\Feature;

use App\Jobs\EnrichMediaWithAiJob;
use App\Models\Genre;
use App\Models\Movie;
use App\Models\Series;
use App\Models\Setting;
use App\Services\DeepSeekService;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DeepSeekEnrichmentTest extends TestCase
{
    use RefreshDatabase;

    private function enableDeepSeek(string $apiKey = 'sk-deepseek-test'): void
    {
        app(SettingsService::class)->setMany([
            'deepseek_api_key' => $apiKey,
            'deepseek_enabled' => '1',
            'deepseek_auto_seo' => '1',
            'deepseek_model' => 'deepseek-chat',
        ]);
    }

    public function test_deepseek_api_key_is_encrypted_at_rest_and_validated(): void
    {
        $this->enableDeepSeek('sk-secret-deepseek-999');

        $raw = Setting::where('key', 'deepseek_api_key')->first();
        $this->assertNotNull($raw);
        $this->assertSame('sk-secret-deepseek-999', $raw->value);
        $this->assertNotSame('sk-secret-deepseek-999', $raw->getRawOriginal('value'));

        Http::fake([
            'https://api.deepseek.com/models' => Http::response(['data' => [['id' => 'deepseek-chat']]], 200),
        ]);

        $check = app(DeepSeekService::class)->validateApiKey('sk-secret-deepseek-999');
        $this->assertTrue($check['valid']);
    }

    public function test_sanitize_editorial_html_keeps_internal_links_and_strips_unsafe_tags_and_external_links(): void
    {
        $service = app(DeepSeekService::class);

        $dirty = '<h3>¿Por qué verla?</h3>'
            .'<p onclick="alert(1)">Explora más en <a href="/peliculas?genre=accion" target="_blank">Acción</a> y '
            .'<a href="https://malicious.example.com/spam">enlace externo</a>.</p>'
            .'<script>alert("xss")</script>'
            .'<ul><li>Ritmo <strong>intenso</strong></li></ul>';

        $clean = $service->sanitizeEditorialHtml($dirty);

        $this->assertStringContainsString('<h3>¿Por qué verla?</h3>', $clean);
        $this->assertStringContainsString('<a href="/peliculas?genre=accion">Acción</a>', $clean);
        $this->assertStringContainsString('enlace externo', $clean);
        $this->assertStringNotContainsString('malicious.example.com', $clean);
        $this->assertStringNotContainsString('<script', $clean);
        $this->assertStringNotContainsString('onclick', $clean);
    }

    public function test_enrich_job_updates_movie_seo_synopsis_and_editorial_content_and_renders_on_page(): void
    {
        $this->enableDeepSeek();

        $genre = Genre::create(['name' => 'Acción', 'slug' => 'accion']);
        $movie = Movie::factory()->create([
            'title' => 'Horizonte Final',
            'slug' => 'horizonte-final-2026',
            'status' => 'published',
            'synopsis' => 'Sinopsis original de TMDb.',
        ]);
        $movie->genres()->attach($genre);

        Http::fake([
            'https://api.deepseek.com/chat/completions' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'synopsis' => 'Una historia original reescrita sobre supervivencia en el espacio.',
                            'editorial_html' => '<h3>¿Por qué verla?</h3><p>Una apuesta sólida dentro del cine de <a href="/peliculas?genre=accion">Acción</a>.</p>',
                            'seo_title' => 'Horizonte Final (2026) — Sinopsis y análisis',
                            'seo_description' => 'Descubre de qué trata Horizonte Final (2026), su reparto y detalles clave.',
                        ]),
                    ],
                ]],
            ], 200),
        ]);

        (new EnrichMediaWithAiJob('movie', $movie->id))->handle(app(DeepSeekService::class));

        $movie->refresh();

        $this->assertSame('Una historia original reescrita sobre supervivencia en el espacio.', $movie->synopsis);
        $this->assertStringContainsString('<h3>¿Por qué verla?</h3>', (string) $movie->editorial_content);
        $this->assertStringContainsString('/peliculas?genre=accion', (string) $movie->editorial_content);
        $this->assertSame('Horizonte Final (2026) — Sinopsis y análisis', $movie->seo_title);
        $this->assertSame('Descubre de qué trata Horizonte Final (2026), su reparto y detalles clave.', $movie->seo_description);
        $this->assertNotNull($movie->ai_enriched_at);

        $this->get(route('movie.show', $movie->slug))
            ->assertOk()
            ->assertSee('Horizonte Final (2026) — Sinopsis y análisis', false)
            ->assertSee('<h3>¿Por qué verla?</h3>', false)
            ->assertSee('/peliculas?genre=accion', false);
    }

    public function test_enrich_job_updates_series_and_renders_editorial_section(): void
    {
        $this->enableDeepSeek();

        $series = Series::factory()->create([
            'title' => 'Código Nocturno',
            'slug' => 'codigo-nocturno-2026',
            'status' => 'published',
        ]);

        Http::fake([
            'https://api.deepseek.com/chat/completions' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'synopsis' => 'Serie de intriga tecnológica con ritmo ágil.',
                            'editorial_html' => '<h3>Ambientación</h3><p>Ideal para fans del suspenso en <a href="/series">nuestro catálogo de series</a>.</p>',
                            'seo_title' => 'Código Nocturno (Serie) — Análisis y detalles',
                            'seo_description' => 'Todo sobre Código Nocturno: temporadas, análisis y reparto.',
                        ]),
                    ],
                ]],
            ], 200),
        ]);

        (new EnrichMediaWithAiJob('series', $series->id))->handle(app(DeepSeekService::class));

        $series->refresh();

        $this->assertNotNull($series->ai_enriched_at);
        $this->get(route('series.show', $series->slug))
            ->assertOk()
            ->assertSee('Análisis y detalles')
            ->assertSee('<h3>Ambientación</h3>', false);
    }
}
