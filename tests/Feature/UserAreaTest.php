<?php

namespace Tests\Feature;

use App\Filament\Resources\Comments\Pages\ManageComments;
use App\Filament\Resources\ContentRequests\Pages\EditContentRequest;
use App\Models\Comment;
use App\Models\ContentRequest;
use App\Models\Movie;
use App\Models\SavedTitle;
use App\Models\Series;
use App\Models\User;
use App\Services\TmdbService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class UserAreaTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_is_validated_and_cannot_escalate_permissions(): void
    {
        $this->post(route('register'), ['name' => 'Ana', 'email' => 'ana@example.com', 'password' => 'short', 'password_confirmation' => 'short'])->assertSessionHasErrors('password');
        $this->post(route('register'), ['name' => 'Ana', 'email' => 'ANA@example.com', 'password' => 'secure-test-password', 'password_confirmation' => 'secure-test-password', 'is_admin' => true])->assertRedirect(route('account.list'));
        $user = User::where('email', 'ana@example.com')->firstOrFail();
        $this->assertFalse($user->is_admin);
        $this->assertTrue(Hash::check('secure-test-password', $user->password));
        $this->assertAuthenticatedAs($user);
        $this->get('/admin/content-requests')->assertForbidden();
        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();
        $this->post(route('register'), ['name' => 'Otra', 'email' => 'ana@example.com', 'password' => 'secure-test-password', 'password_confirmation' => 'secure-test-password'])->assertSessionHasErrors('email');
    }

    public function test_login_returns_to_title_without_saving_and_rejects_invalid_credentials(): void
    {
        $user = User::factory()->create();
        $movie = Movie::factory()->create();
        $this->get(route('login', ['return' => '/pelicula/'.$movie->slug]))->assertOk();
        $this->post(route('login'), ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('movie.show', $movie));
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseCount('saved_titles', 0);
    }

    public function test_password_recovery_uses_broker_and_token_only_once(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->post(route('password.email'), ['email' => $user->email])->assertSessionHas('status');
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user): bool {
            $data = ['token' => $notification->token, 'email' => $user->email, 'password' => 'my-new-long-password', 'password_confirmation' => 'my-new-long-password'];
            $this->get(route('password.reset', ['token' => $notification->token, 'email' => $user->email]))->assertOk()->assertSee('noindex, follow');
            $this->post(route('password.update'), $data)->assertRedirect(route('login'));
            $this->assertTrue(Hash::check('my-new-long-password', $user->fresh()->password));
            $this->post(route('password.update'), $data)->assertSessionHasErrors('email');

            return true;
        });
        $this->travel(61)->seconds();
        $this->post(route('password.email'), ['email' => 'unknown@example.com'])->assertSessionHas('status')->assertSessionHasNoErrors();
    }

    public function test_private_routes_require_login_and_other_users_data_is_not_visible(): void
    {
        $this->get(route('account.list'))->assertRedirect(route('login'));
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $movie = Movie::factory()->create(['title' => 'Solo para el propietario']);
        SavedTitle::factory()->create(['user_id' => $owner->id, 'media_id' => $movie->id]);
        Comment::factory()->create(['user_id' => $owner->id, 'body' => 'Opinión privada pendiente']);
        ContentRequest::factory()->create(['user_id' => $owner->id, 'title' => 'Pedido privado']);
        $this->actingAs($other)->get(route('account.list'))->assertOk()->assertDontSee($movie->title)->assertSee('noindex, follow')->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertHeader('Cache-Control', 'no-store, private');
        $this->get(route('account.comments'))->assertOk()->assertDontSee('Opinión privada pendiente');
        $this->get(route('account.requests'))->assertOk()->assertDontSee('Pedido privado');
        $this->delete(route('account.saved.destroy', ['movie', $movie->id]))->assertRedirect();
        $this->assertDatabaseCount('saved_titles', 1);
    }

    public function test_watchlist_is_unique_filtered_and_withdrawn_titles_are_redacted(): void
    {
        $user = User::factory()->create();
        $movie = Movie::factory()->create(['title' => 'Película guardada']);
        $series = Series::factory()->create(['title' => 'Serie guardada']);
        $this->actingAs($user)->postJson(route('account.saved.store', ['movie', $movie->id]), ['user_id' => 999])->assertOk()->assertJson(['saved' => true]);
        $this->postJson(route('account.saved.store', ['movie', $movie->id]))->assertOk();
        $this->postJson(route('account.saved.store', ['series', $series->id]))->assertOk();
        $this->assertDatabaseCount('saved_titles', 2);
        $this->get(route('account.list', ['type' => 'movie']))->assertOk()->assertSee($movie->title)->assertDontSee($series->title);
        $movie->update(['status' => 'draft']);
        $this->get(route('account.list'))->assertOk()->assertSee('Título no disponible')->assertDontSee($movie->title);
        $this->postJson(route('account.saved.store', ['movie', $movie->id]))->assertNotFound();
        $this->deleteJson(route('account.saved.destroy', ['movie', $movie->id]))->assertOk()->assertJson(['saved' => false]);
        $this->assertDatabaseCount('saved_titles', 1);
        $this->postJson('/mi-cuenta/lista/user/1')->assertNotFound();
    }

    public function test_comments_are_pending_plaintext_and_only_approved_comments_are_public(): void
    {
        $user = User::factory()->create(['name' => 'Nombre visible']);
        $movie = Movie::factory()->create();
        $this->post(route('account.comments.store', ['movie', $movie->id]), ['body' => 'Invitado'])->assertRedirect(route('login'));
        $this->actingAs($user)->post(route('account.comments.store', ['movie', $movie->id]), ['body' => '<script>alert(1)</script>', 'status' => 'approved', 'user_id' => 999])->assertRedirect();
        $comment = Comment::firstOrFail();
        $this->assertSame('pending', $comment->status);
        $this->assertSame($user->id, $comment->user_id);
        $this->get(route('account.comments'))->assertOk()->assertSee('&lt;script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
        $this->post(route('logout'));
        $this->get(route('movie.show', $movie))->assertOk()->assertDontSee('alert(1)');
        $comment->update(['status' => 'approved']);
        $this->get(route('movie.show', $movie))->assertOk()->assertSee('Nombre visible')->assertSee('&lt;script&gt;', false)->assertDontSee($user->email)->assertDontSee('<script>alert(1)</script>', false);
        $comment->update(['status' => 'rejected']);
        $this->get(route('movie.show', $movie))->assertOk()->assertDontSee('alert(1)');
    }

    public function test_manual_requests_ignore_admin_fields_and_deduplicate_per_user(): void
    {
        $user = User::factory()->create();
        $data = ['type' => 'series', 'title' => 'Una serie pendiente', 'year' => 2025, 'note' => 'En español', 'status' => 'available', 'available_id' => 1, 'admin_reply' => 'Inyectado'];
        $this->actingAs($user)->post(route('account.requests.store'), $data)->assertRedirect(route('account.requests'));
        $this->post(route('account.requests.store'), $data)->assertRedirect();
        $this->assertDatabaseCount('content_requests', 1);
        $entry = ContentRequest::firstOrFail();
        $this->assertSame('pending', $entry->status);
        $this->assertNull($entry->admin_reply);
        $this->assertNull($entry->available_id);
        $this->actingAs(User::factory()->create())->post(route('account.requests.store'), $data)->assertRedirect();
        $this->assertDatabaseCount('content_requests', 2);
        $entry->update(['status' => 'rejected']);
        $this->actingAs($user)->post(route('account.requests.store'), $data)->assertRedirect();
        $this->assertDatabaseCount('content_requests', 3);
        $this->post(route('account.requests.store'), ['type' => 'user', 'title' => ''])->assertSessionHasErrors(['type', 'title']);
    }

    public function test_tmdb_search_is_server_side_and_selected_titles_are_verified(): void
    {
        $user = User::factory()->create();
        $movie = Movie::factory()->create(['tmdb_id' => 123]);
        $this->mock(TmdbService::class, function ($mock): void {
            $mock->shouldReceive('searchMovies')->once()->with('Example')->andReturn([['id' => 123, 'title' => 'Example', 'release_date' => '2024-01-01', 'poster_path' => '/poster.jpg', 'secret' => 'not-public']]);
            $mock->shouldReceive('getMovieDetails')->with(123)->andReturn(['id' => 123, 'title' => 'Verified title', 'release_date' => '2024-01-01']);
            $mock->shouldReceive('getTvDetails')->with(999)->andThrow(new \RuntimeException('Unavailable'));
        });
        $this->actingAs($user)->getJson(route('account.requests.search', ['type' => 'movie', 'q' => 'Example']))->assertOk()->assertJsonPath('results.0.available', route('movie.show', $movie))->assertDontSee('not-public');
        $this->post(route('account.requests.store'), ['type' => 'movie', 'title' => 'Tampered', 'tmdb_id' => 123])->assertRedirect(route('movie.show', $movie));
        $this->post(route('account.requests.store'), ['type' => 'series', 'title' => 'Manual alternative', 'tmdb_id' => 999])->assertSessionHasErrors('tmdb_id');
        $this->assertDatabaseCount('content_requests', 0);
        $this->post(route('account.requests.store'), ['type' => 'series', 'title' => 'Manual alternative'])->assertRedirect(route('account.requests'));
        $this->assertDatabaseCount('content_requests', 1);
    }

    public function test_admin_moderation_and_available_link_validation(): void
    {
        $admin = User::factory()->admin()->create();
        $comment = Comment::factory()->create();
        $entry = ContentRequest::factory()->create();
        $movie = Movie::factory()->create();
        $draft = Movie::factory()->draft()->create();
        $this->actingAs($admin);
        Livewire::test(ManageComments::class)->callTableAction('approved', $comment)->assertHasNoTableActionErrors();
        $this->assertSame('approved', $comment->fresh()->status);
        Livewire::test(ManageComments::class)->callTableAction('pending', $comment)->assertHasNoTableActionErrors();
        $this->assertSame('pending', $comment->fresh()->status);
        Livewire::test(EditContentRequest::class, ['record' => $entry->id])->fillForm(['status' => 'available', 'available_id' => $draft->id])->call('save')->assertHasFormErrors(['available_id']);
        Livewire::test(EditContentRequest::class, ['record' => $entry->id])->fillForm(['status' => 'available', 'available_id' => $movie->id, 'admin_reply' => 'Ya puedes verla.'])->call('save')->assertHasNoFormErrors();
        $this->assertSame('available', $entry->fresh()->status);
        $this->assertSame(route('movie.show', $movie), $entry->fresh()->available_url);
        $this->actingAs($entry->user)->get(route('account.requests'))->assertOk()->assertSee('Ya puedes verla.')->assertSee(route('movie.show', $movie), false);
        $movie->update(['status' => 'draft']);
        $this->get(route('account.requests'))->assertOk()->assertDontSee(route('movie.show', $movie), false);
    }

    public function test_authentication_is_rate_limited_and_pages_render_without_indexing(): void
    {
        foreach (['login', 'register', 'password.request'] as $route) {
            $this->get(route($route))->assertOk()->assertSee('noindex, follow');
        }
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login'), ['email' => 'bad@example.com', 'password' => 'incorrect'])->assertRedirect();
        }
        $this->post(route('login'), ['email' => 'bad@example.com', 'password' => 'incorrect'])->assertStatus(429);
        $this->actingAs(User::factory()->create())->get(route('account.requests.create'))->assertOk()->assertSee('Continuar manualmente')->assertSee('noindex, follow');
        $this->get('/admin/comments')->assertForbidden();
        $this->get('/admin/content-requests')->assertForbidden();
    }
}
