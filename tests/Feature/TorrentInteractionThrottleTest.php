<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\Torrent;
use App\Models\User;
use App\Services\MembershipService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TorrentInteractionThrottleTest extends TestCase
{
    use RefreshDatabase;

    private function member(): User
    {
        $user = User::factory()->create();
        app(MembershipService::class)->grant($user, 'supporter', now()->addMonth());

        return $user;
    }

    public function test_download_tracking_is_rate_limited_per_visitor(): void
    {
        $movie = Movie::factory()->create(['status' => 'published']);
        $torrent = Torrent::factory()->for($movie)->create();
        $this->actingAs($this->member());

        for ($attempt = 1; $attempt <= 30; $attempt++) {
            $this->postJson(route('torrents.track', $torrent))->assertOk();
        }

        $this->postJson(route('torrents.track', $torrent))->assertStatus(429);
    }

    public function test_guests_only_get_one_tracked_download(): void
    {
        $movie = Movie::factory()->create(['status' => 'published']);
        $torrent = Torrent::factory()->for($movie)->create();

        $this->postJson(route('torrents.track', $torrent))->assertOk();
        $this->postJson(route('torrents.track', $torrent))
            ->assertStatus(403)
            ->assertJsonPath('requires_login', true);
    }

    public function test_reporting_links_is_rate_limited_per_visitor(): void
    {
        $movie = Movie::factory()->create(['status' => 'published']);
        $torrent = Torrent::factory()->for($movie)->create();

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->postJson(route('torrents.report', $torrent), ['reason' => 'dead_link'])->assertOk();
        }

        $this->postJson(route('torrents.report', $torrent), ['reason' => 'dead_link'])->assertStatus(429);
    }
}
