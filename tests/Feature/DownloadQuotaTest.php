<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\Torrent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DownloadQuotaTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_gets_one_free_download_and_is_asked_to_login_on_second(): void
    {
        $movie = Movie::factory()->create(['status' => 'published']);
        $torrent = Torrent::factory()->create(['movie_id' => $movie->id, 'is_verified' => true]);

        $this->get(route('downloads.movie', $movie))
            ->assertOk()
            ->assertSee('Primera descarga de cortesía');

        $this->postJson(route('torrents.track', $torrent))
            ->assertOk()
            ->assertJsonPath('quota.remaining', 0)
            ->assertJsonPath('quota.requires_login', true);

        $this->postJson(route('torrents.track', $torrent))
            ->assertForbidden()
            ->assertJsonPath('requires_login', true);

        $this->get(route('downloads.movie', $movie))
            ->assertOk()
            ->assertSee('Descarga de prueba utilizada')
            ->assertSee('Inicia sesión para descargar');

        // Aunque borre sesión y cookies, la misma IP sigue bloqueada
        $this->flushSession();
        $this->withUnencryptedCookies([])
            ->postJson(route('torrents.track', $torrent))
            ->assertForbidden()
            ->assertJsonPath('requires_login', true);
    }

    public function test_free_user_gets_five_downloads_and_is_prompted_for_membership_afterwards(): void
    {
        $user = User::factory()->create(['membership_tier' => 'free', 'free_downloads_used' => 0]);
        $movie = Movie::factory()->create(['status' => 'published']);
        $torrent = Torrent::factory()->create(['movie_id' => $movie->id, 'is_verified' => true]);

        $this->actingAs($user)
            ->get(route('downloads.movie', $movie))
            ->assertOk()
            ->assertSee('5 de 5 descargas disponibles');

        for ($i = 1; $i <= 5; $i++) {
            $this->actingAs($user)
                ->postJson(route('torrents.track', $torrent))
                ->assertOk()
                ->assertJsonPath('quota.used', $i);
        }

        $this->actingAs($user)
            ->postJson(route('torrents.track', $torrent))
            ->assertForbidden()
            ->assertJsonPath('requires_membership', true);

        $this->actingAs($user)
            ->get(route('downloads.movie', $movie))
            ->assertOk()
            ->assertSee('Límite de descargas alcanzado (5/5)')
            ->assertSee('Actualiza tu membresía');
    }

    public function test_paid_member_has_unlimited_downloads(): void
    {
        $member = User::factory()->create([
            'membership_tier' => 'premium',
            'membership_expires_at' => now()->addMonth(),
        ]);
        $movie = Movie::factory()->create(['status' => 'published']);
        $torrent = Torrent::factory()->create(['movie_id' => $movie->id, 'is_verified' => true]);

        $this->actingAs($member)
            ->get(route('downloads.movie', $movie))
            ->assertOk()
            ->assertDontSee('Plan gratuito');

        for ($i = 0; $i < 7; $i++) {
            $this->actingAs($member)
                ->postJson(route('torrents.track', $torrent))
                ->assertOk()
                ->assertJsonPath('quota.mode', 'unlimited');
        }
    }

    public function test_free_user_daily_download_quota_resets_the_next_day(): void
    {
        $user = User::factory()->create([
            'membership_tier' => 'free',
            'free_downloads_used' => 0,
        ]);
        $movie = Movie::factory()->create(['status' => 'published']);
        $torrent = Torrent::factory()->create(['movie_id' => $movie->id, 'is_verified' => true]);

        for ($i = 1; $i <= 5; $i++) {
            $this->actingAs($user)
                ->postJson(route('torrents.track', $torrent))
                ->assertOk();
        }

        $this->actingAs($user)
            ->postJson(route('torrents.track', $torrent))
            ->assertForbidden()
            ->assertJsonPath('requires_membership', true);

        $this->travel(1)->days();

        $this->actingAs($user)
            ->get(route('downloads.movie', $movie))
            ->assertOk()
            ->assertSee('5 de 5 descargas disponibles hoy');

        $this->actingAs($user)
            ->postJson(route('torrents.track', $torrent))
            ->assertOk()
            ->assertJsonPath('quota.used', 1)
            ->assertJsonPath('quota.remaining', 4);
    }
}
