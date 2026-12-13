<?php

namespace Tests\Unit;

use App\Services\Scraper\ProxyPool;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProxyPoolTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, string>  $overrides
     */
    private function pool(array $overrides = []): ProxyPool
    {
        $settings = app(SettingsService::class);
        $settings->set('scraper_proxy_mode', $overrides['mode'] ?? 'rotate');
        $settings->set('scraper_proxy_list', $overrides['list'] ?? "http://usuario:clave@1.1.1.1:8080\nhttp://2.2.2.2:3128\nno-es-proxy\nsocks5://3.3.3.3:1080");

        return app(ProxyPool::class);
    }

    public function test_it_only_keeps_valid_proxies(): void
    {
        $this->assertSame([
            'http://usuario:clave@1.1.1.1:8080',
            'http://2.2.2.2:3128',
            'socks5://3.3.3.3:1080',
        ], $this->pool()->all());
    }

    public function test_it_masks_credentials(): void
    {
        $this->assertSame('http://1.1.1.1:8080', $this->pool()->mask('http://usuario:clave@1.1.1.1:8080'));
    }

    public function test_off_mode_returns_no_proxy(): void
    {
        $this->assertNull($this->pool(['mode' => 'off'])->forRequest());
    }

    public function test_rotate_mode_returns_a_configured_proxy(): void
    {
        $pool = $this->pool();

        $this->assertContains($pool->forRequest(), $pool->all());
    }

    public function test_sticky_mode_keeps_the_same_proxy(): void
    {
        $pool = $this->pool(['mode' => 'sticky']);

        $this->assertSame($pool->forRequest(), $pool->forRequest());
    }

    public function test_a_proxy_in_cooldown_is_skipped(): void
    {
        $pool = $this->pool(['mode' => 'single']);
        $first = $pool->forRequest();

        $pool->rotateAfter($first);
        $pool->rotateAfter($first);

        $this->assertNotSame($first, $pool->forRequest());
    }
}
