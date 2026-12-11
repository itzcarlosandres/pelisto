<?php

namespace Tests\Feature;

use App\Filament\Resources\Comments\CommentResource;
use App\Filament\Widgets\CatalogOverview;
use App\Models\Comment;
use App\Models\Movie;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $this->get('/admin/movies')->assertRedirect('/admin/login');
    }

    public function test_admin_login_uses_the_catalog_as_a_decorative_background(): void
    {
        $movie = Movie::factory()->create([
            'poster_path' => 'posters/admin-login.jpg',
            'status' => 'published',
        ]);

        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('Acceso privado para gestionar el catálogo y la comunidad.')
            ->assertSee($movie->poster_url, false);
    }

    public function test_admins_can_list_movies(): void
    {
        $admin = User::factory()->admin()->create();
        $movie = Movie::factory()->create(['title' => 'Pelicula Admin']);

        $this->actingAs($admin)
            ->get('/admin/movies')
            ->assertOk()
            ->assertSee($movie->title);
    }

    public function test_admins_can_open_the_movie_creation_form(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/admin/movies/create')
            ->assertOk()
            ->assertSee('Buscar película');
    }

    public function test_admins_can_open_the_movie_edit_form_with_its_relation_managers(): void
    {
        $admin = User::factory()->admin()->create();
        $movie = Movie::factory()->create();

        $this->actingAs($admin)
            ->get('/admin/movies/'.$movie->slug.'/edit')
            ->assertOk()
            ->assertSee('Torrents');
    }

    public function test_admins_can_list_reports(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/admin/reports')
            ->assertOk();
    }

    public function test_admins_can_list_genres_and_qualities(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/admin/genres')
            ->assertOk()
            ->assertSee('Categorías / Géneros');

        $this->actingAs($admin)
            ->get('/admin/qualities')
            ->assertOk()
            ->assertSee('Calidades');
    }

    public function test_admins_see_the_dashboard_widgets(): void
    {
        $admin = User::factory()->admin()->create();
        Movie::factory()->create();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk();

        Livewire::test(CatalogOverview::class)
            ->assertSee('Títulos publicados')
            ->assertSee('Descargas totales')
            ->assertSee('Pendiente de atención');
    }

    public function test_comment_creation_creates_database_notification_for_admins(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();
        $movie = Movie::factory()->create(['title' => 'Película Comentada']);

        $this->actingAs($user)
            ->post(route('account.comments.store', ['movie', $movie->id]), [
                'body' => 'Excelente película, me ha encantado.',
            ])
            ->assertRedirect();

        $this->assertSame(1, $admin->notifications()->count());
        $notification = $admin->notifications()->first();
        $this->assertStringContainsString('Nuevo comentario para moderar', $notification->data['title']);
        $this->assertStringContainsString('Película Comentada', $notification->data['body']);
    }

    public function test_comment_resource_navigation_badge_reflects_pending_comments(): void
    {
        $admin = User::factory()->admin()->create();
        Comment::factory()->count(3)->create(['status' => 'pending']);
        Comment::factory()->create(['status' => 'approved']);

        $this->actingAs($admin);
        $this->assertSame('3', CommentResource::getNavigationBadge());
        $this->assertSame('warning', CommentResource::getNavigationBadgeColor());
    }
}
