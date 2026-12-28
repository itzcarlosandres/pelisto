<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\Series;
use App\Models\Torrent;
use App\Services\SettingsService;
use App\Support\HtmlSanitizer;
use App\Support\SafeScraperUrl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_network_webhook_requires_valid_hmac_signature(): void
    {
        Queue::fake();

        $settings = app(SettingsService::class);
        $settings->set('satellite_enabled', '1');
        $settings->set('satellite_hub_url', 'https://hub.example.com');
        $settings->set('satellite_hub_token', 'pm_net_supersecrettoken1234567890');

        // Unsigned request with only public hub URL must be rejected
        $this->postJson('/api/v1/network/webhook', ['hub' => 'https://hub.example.com'])
            ->assertStatus(401);

        // Valid HMAC signature must be accepted
        $timestamp = (string) now()->timestamp;
        $signature = hash_hmac('sha256', 'https://hub.example.com|'.$timestamp, hash('sha256', 'pm_net_supersecrettoken1234567890'));

        $this->withHeaders([
            'X-Network-Timestamp' => $timestamp,
            'X-Network-Signature' => $signature,
        ])->postJson('/api/v1/network/webhook', ['hub' => 'https://hub.example.com'])
            ->assertOk()
            ->assertJsonPath('queued', true);
    }

    public function test_series_torrent_download_respects_membership_and_quota(): void
    {
        config(['membership.require_membership' => false]);

        $series = Series::create(['title' => 'Serie Test', 'status' => 'published']);
        $torrent = Torrent::create([
            'series_id' => $series->id,
            'quality' => '1080p',
            'magnet_link' => 'magnet:?xt=urn:btih:1234567890abcdef1234567890abcdef12345678',
            'is_active' => true,
        ]);

        $this->get(route('series.torrent.download', $torrent))
            ->assertRedirect($torrent->safe_magnet_link);

        $this->assertSame(1, $torrent->fresh()->downloads_count);
    }

    public function test_editorial_html_sanitizer_strips_xss_and_preserves_safe_markup(): void
    {
        $dirty = '<p onclick="alert(1)">Hola <strong>mundo</strong></p><script>alert(2)</script><img src=x onerror=alert(3)>';
        $clean = HtmlSanitizer::cleanEditorial($dirty);

        $this->assertSame('<p>Hola <strong>mundo</strong></p>', $clean);
    }

    public function test_movie_and_series_detail_escape_injected_editorial_scripts(): void
    {
        $movie = Movie::factory()->create([
            'editorial_content' => '<p>Reseña</p><script>window.__xss=1;</script>',
        ]);

        $this->get(route('movie.show', $movie->slug))
            ->assertOk()
            ->assertSee('<p>Reseña</p>', false)
            ->assertDontSee('<script>window.__xss=1;</script>', false);
    }

    public function test_scraper_url_validator_blocks_ssrf_and_mismatched_hosts(): void
    {
        $this->assertFalse(SafeScraperUrl::isAllowed('http://127.0.0.1/admin', 'https://dontorrent.tips'));
        $this->assertFalse(SafeScraperUrl::isAllowed('http://169.254.169.254/latest/meta-data/', 'https://dontorrent.tips'));
        $this->assertFalse(SafeScraperUrl::isAllowed('file:///etc/passwd', 'https://dontorrent.tips'));
        $this->assertFalse(SafeScraperUrl::isAllowed('https://evil.example.com/pelicula', 'https://dontorrent.tips'));
        $this->assertTrue(SafeScraperUrl::isAllowed('https://dontorrent.tips/pelicula/123-demo', 'https://dontorrent.tips'));
    }
}
