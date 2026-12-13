<?php

namespace Tests\Feature;

use App\Services\Scraper\MejortorrentClient;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MejortorrentClientResilienceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $settings = app(SettingsService::class);
        $settings->set('mejortorrent_base_url', 'https://portal.test');
        $settings->set('scraper_request_delay_ms', '0');
        $settings->set('scraper_max_retries', '2');
    }

    public function test_it_retries_after_a_429(): void
    {
        Http::fake([
            'portal.test/*' => Http::sequence()
                ->push('Too many requests', 429, ['Retry-After' => '1'])
                ->push('<html>ok</html>', 200),
        ]);

        $html = app(MejortorrentClient::class)->fetchHtml('https://portal.test/pelicula/1/titulo', false);

        $this->assertSame('<html>ok</html>', $html);
        Http::assertSentCount(2);
    }

    public function test_it_stops_and_flags_captcha_on_a_cloudflare_challenge(): void
    {
        app(SettingsService::class)->set('mejortorrent_cf_clearance', 'cookie-vieja');
        Http::fake([
            'portal.test/*' => Http::response('<html><title>Just a moment...</title></html>', 403, ['cf-mitigated' => 'challenge']),
        ]);

        $client = app(MejortorrentClient::class);
        $html = $client->fetchHtml('https://portal.test/pelicula/2/titulo', false);

        $this->assertNull($html);
        $this->assertTrue($client->wasCaptchaRequired());
        $this->assertSame('', (string) app(SettingsService::class)->get('mejortorrent_cf_clearance', ''));
        Http::assertSentCount(2);
    }

    public function test_it_does_not_retry_a_not_found_response(): void
    {
        Http::fake([
            'portal.test/*' => Http::response('not found', 404),
        ]);

        $this->assertNull(app(MejortorrentClient::class)->fetchHtml('https://portal.test/pelicula/3/titulo', false));
        Http::assertSentCount(1);
    }
}
