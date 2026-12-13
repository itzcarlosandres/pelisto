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

    private function withUsedDownloads(User $user, int $used): User
    {
        $user->forceFill(['free_downloads_used' => $used])->save();

        return $user;
    }

    public function test_guests_with_a_free_download_see_the_links(): void
    {
        $movie = $this->movieWithDirectLink();

        $this->get(route('downloads.movie', $movie))
            ->assertOk()
            ->assertSee('enlace-secreto')
            ->assertSee('Abrir magnet', false);
    }

    public function test_guests_without_quota_are_asked_to_login(): void
    {
        $movie = $this->movieWithDirectLink();

        $this->withSession(['guest_downloads_used' => 1])
            ->get(route('downloads.movie', $movie))
            ->assertOk()
            ->assertSee('Inicia sesión para seguir descargando')
            ->assertDontSee('enlace-secreto');
    }

    public function test_free_users_have_five_downloads(): void
    {
        $movie = $this->movieWithDirectLink();
        $user = User::factory()->create(['free_downloads_used' => 0]);

        $this->actingAs($user)
            ->get(route('downloads.movie', $movie))
            ->assertOk()
            ->assertSee('enlace-secreto');

        $this->withUsedDownloads($user, 5);

        $this->actingAs($user)
            ->get(route('downloads.movie', $movie))
            ->assertOk()
            ->assertSee('Descargas ilimitadas con Membresía')
            ->assertDontSee('enlace-secreto');
    }

    public function test_members_download_without_limits(): void
    {
        $movie = $this->movieWithDirectLink();
        $member = $this->withUsedDownloads($this->member(), 5);

        $this->actingAs($member)
            ->get(route('downloads.movie', $movie))
            ->assertOk()
            ->assertSee('enlace-secreto')
            ->assertDontSee('Descargas ilimitadas con Membresía');
    }

    public function test_expired_members_fall_back_to_the_free_quota(): void
    {
        $movie = $this->movieWithDirectLink();
        $user = User::factory()->create([
            'membership_tier' => 'supporter',
            'membership_expires_at' => now()->subDay(),
            'free_downloads_used' => 5,
        ]);

        $this->actingAs($user)
            ->get(route('downloads.movie', $movie))
            ->assertOk()
            ->assertSee('Descargas ilimitadas con Membresía')
            ->assertDontSee('enlace-secreto');
    }

    public function test_revoking_a_membership_removes_unlimited_access(): void
    {
        $movie = $this->movieWithDirectLink();
        $member = $this->withUsedDownloads($this->member(), 5);

        $this->actingAs($member)
            ->get(route('downloads.movie', $movie))
            ->assertSee('enlace-secreto');

        app(MembershipService::class)->revoke($member);

        $this->actingAs($member)
            ->get(route('downloads.movie', $movie))
            ->assertOk()
            ->assertSee('Descargas ilimitadas con Membresía')
            ->assertDontSee('enlace-secreto');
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
}
