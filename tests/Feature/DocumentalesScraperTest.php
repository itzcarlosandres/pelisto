<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Scraper\MejortorrentClient;
use App\Services\Scraper\MejortorrentParser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class DocumentalesScraperTest extends TestCase
{
    use RefreshDatabase;

    public function test_parser_extracts_documentales_cards(): void
    {
        $html = <<<'HTML'
        <div class="grid">
            <a href="/documental/4278/4278/Happy-Jail">
                <img src="/uploads/thumbs/4278.jpg" alt="Happy Jail">
            </a>
            <a href="/documental/2672/2672/Drag-Race-Espaa">
                <img src="/uploads/thumbs/2672-[4K].jpg" alt="Drag Race España">
            </a>
        </div>
        HTML;

        $parser = app(MejortorrentParser::class);
        $cards = $parser->parseDocumentalesCards($html, 'https://dontorrent.bargains');

        $this->assertCount(2, $cards);
        $this->assertSame('Happy Jail', $cards[0]['title']);
        $this->assertSame('https://dontorrent.bargains/documental/4278/4278/Happy-Jail', $cards[0]['url']);
        $this->assertSame('2160p 4K', $cards[1]['quality']);
    }

    public function test_admin_can_fetch_documentales_catalog_endpoint(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $mockClient = Mockery::mock(MejortorrentClient::class)->makePartial();
        $mockClient->shouldReceive('getBaseUrl')->andReturn('https://dontorrent.bargains');
        $mockClient->shouldReceive('getDocumentalesCatalogHtml')->with(1)->andReturn(
            '<a href="/documental/4274/4274/800-metros"><img src="/uploads/4274.jpg"></a>'
        );
        $this->app->instance(MejortorrentClient::class, $mockClient);

        $this->actingAs($admin)
            ->getJson('/admin/api/mejortorrent/documentales?page=1')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.title', '800 metros');
    }
}
