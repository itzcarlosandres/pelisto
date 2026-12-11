<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\Torrent;
use App\Models\User;
use App\Services\MembershipService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MembershipGatingTest extends TestCase
{
    use RefreshDatabase;

    private function movieWithTorrent(): Movie
    {
        $movie = Movie::factory()->create(['status' => 'published']);
        Torrent::factory()->for($movie)->create();

        return $movie;
    }

    private function movieWithDirectLink(): Movie
    {
        $movie = $this->movieWithTorrent();
        $movie->downloadLinks()->create([
            'server' => 'Mega',
            'url' => 'https://mega.example/enlace-secreto',
            'quality' => '1080p',
            'is_active' => true,
        ]);

        return $movie;
    }

    private function member(): User
    {
        $user = User::factory()->create();
        app(MembershipService::class)->grant($user, 'supporter', now()->addMonth());

        return $user;
    }

    public function test_guests_see_the_membership_call_to_action_instead_of_direct_links(): void
    {
        $movie = $this->movieWithDirectLink();

        $this->get(route('downloads.movie', $movie))
            ->assertOk()
            ->assertSee('Descarga directa para miembros')
            ->assertDontSee('enlace-secreto');
    }

    public function test_free_users_do_not_see_direct_links(): void
    {
        $movie = $this->movieWithDirectLink();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('downloads.movie', $movie))
            ->assertOk()
            ->assertSee('Descarga directa para miembros')
            ->assertDontSee('enlace-secreto');
    }

    public function test_members_see_direct_links(): void
    {
        $movie = $this->movieWithDirectLink();

        $this->actingAs($this->member())
            ->get(route('downloads.movie', $movie))
            ->assertOk()
            ->assertSee('enlace-secreto')
            ->assertDontSee('Descarga directa para miembros');
    }

    public function test_expired_members_lose_direct_links(): void
    {
        $movie = $this->movieWithDirectLink();
        $user = User::factory()->create([
            'membership_tier' => 'supporter',
            'membership_expires_at' => now()->subDay(),
        ]);

        $this->actingAs($user)
            ->get(route('downloads.movie', $movie))
            ->assertOk()
            ->assertSee('Descarga directa para miembros')
            ->assertDontSee('enlace-secreto');
    }

    public function test_guests_do_not_see_torrent_links(): void
    {
        $movie = $this->movieWithTorrent();

        $this->get(route('downloads.movie', $movie))
            ->assertOk()
            ->assertSee('Descarga para miembros')
            ->assertDontSee('Abrir magnet', false);
    }

    public function test_members_see_torrent_links(): void
    {
        $movie = $this->movieWithTorrent();

        $this->actingAs($this->member())
            ->get(route('downloads.movie', $movie))
            ->assertOk()
            ->assertSee('Abrir magnet', false)
            ->assertDontSee('Descarga para miembros');
    }

    public function test_the_torrent_file_route_requires_login_and_membership(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('torrents/example.torrent', 'torrent-test-content');
        $torrent = Torrent::factory()->create(['torrent_file_path' => 'torrents/example.torrent']);

        $this->get(route('downloads.file', $torrent))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->get(route('downloads.file', $torrent))
            ->assertRedirect(route('membership.index'));

        $this->actingAs($this->member())
            ->get(route('downloads.file', $torrent))
            ->assertOk();
    }

    public function test_online_videos_are_member_only(): void
    {
        $movie = Movie::factory()->create(['status' => 'published']);
        $movie->videos()->create([
            'server_name' => 'Streamwish',
            'title' => 'Película completa',
            'embed_url' => 'https://example.com/embed/abc',
            'language' => 'Latino',
            'quality' => '1080p',
            'is_active' => true,
        ]);

        $this->get(route('movie.show', $movie))
            ->assertOk()
            ->assertSee('Reproducción online para miembros')
            ->assertDontSee('movie-player-iframe', false);

        $this->actingAs($this->member())
            ->get(route('movie.show', $movie))
            ->assertOk()
            ->assertSee('movie-player-iframe', false)
            ->assertDontSee('Reproducción online para miembros');
    }

    public function test_admins_keep_full_access(): void
    {
        $movie = $this->movieWithDirectLink();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('downloads.movie', $movie))
            ->assertOk()
            ->assertSee('enlace-secreto')
            ->assertSee('Abrir magnet', false);
    }

    public function test_revoking_a_membership_locks_the_content_again(): void
    {
        $movie = $this->movieWithTorrent();
        $member = $this->member();

        $this->actingAs($member)
            ->get(route('downloads.movie', $movie))
            ->assertOk()
            ->assertSee('Abrir magnet', false);

        app(MembershipService::class)->revoke($member);

        $this->actingAs($member)
            ->get(route('downloads.movie', $movie))
            ->assertOk()
            ->assertSee('Descarga para miembros')
            ->assertDontSee('Abrir magnet', false);
    }
}
