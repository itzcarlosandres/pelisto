<?php

namespace Tests\Feature;

use App\Models\Genre;
use App\Models\Movie;
use App\Models\SavedTitle;
use App\Models\Series;
use App\Models\TitleVisit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class RecommendationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'site.slider_enabled' => false,
            'site.home_sections' => [],
            'site.recommendations_enabled' => true,
            'site.recommendations_count' => 12,
            'site.recommendation_items' => [],
        ]);
        Cache::flush();
    }

    public function test_visitors_see_a_popular_editorial_fallback_without_creating_private_history(): void
    {
        $popular = Movie::factory()->create(['title' => 'Selección popular', 'poster_path' => 'movies/popular.webp', 'views_count' => 900]);
        Movie::factory()->create(['poster_path' => 'movies/quiet.webp', 'views_count' => 1]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Recomendado ahora')
            ->assertSee($popular->title);

        $this->assertDatabaseCount('title_visits', 0);
    }

    public function test_saved_genres_create_private_mixed_recommendations_and_exclude_the_signal_titles(): void
    {
        $user = User::factory()->create();
        $genre = Genre::factory()->create(['name' => 'Misterio']);
        $saved = Movie::factory()->create(['title' => 'Título guardado', 'poster_path' => 'movies/saved.webp']);
        $saved->genres()->attach($genre);
        SavedTitle::factory()->create(['user_id' => $user->id, 'media_id' => $saved->id]);
        $recommended = Series::factory()->create(['title' => 'Serie recomendada', 'poster_path' => 'series/recommended.webp', 'views_count' => 100]);
        $recommended->genres()->attach($genre);
        Movie::factory()->create(['title' => 'Título sin afinidad', 'poster_path' => 'movies/unrelated.webp', 'views_count' => 9999]);

        $response = $this->actingAs($user)->get(route('home'));

        $response->assertOk()
            ->assertSee('Para ti')
            ->assertSee($recommended->title)
            ->assertDontSee($saved->title);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Para ti')
            ->assertSee($recommended->title);
    }

    public function test_visits_are_private_unique_and_can_be_disabled_or_deleted(): void
    {
        $user = User::factory()->create();
        $movie = Movie::factory()->create(['poster_path' => 'movies/visit.webp']);
        $otherMovie = Movie::factory()->create(['poster_path' => 'movies/other.webp']);

        $this->actingAs($user)->get(route('movie.show', $movie))->assertOk();
        $this->travel(1)->minute();
        $this->get(route('movie.show', $movie))->assertOk();
        $this->assertDatabaseCount('title_visits', 1);
        $this->assertDatabaseHas('title_visits', ['user_id' => $user->id, 'media_type' => 'movie', 'media_id' => $movie->id]);

        $this->patch(route('account.recommendations.preferences'), ['enabled' => 0])
            ->assertRedirect()
            ->assertSessionHas('status');
        $this->assertFalse($user->fresh()->personalized_recommendations);
        $this->get(route('movie.show', $otherMovie))->assertOk();
        $this->assertDatabaseCount('title_visits', 1);

        $this->delete(route('account.recommendations.history.destroy'))
            ->assertRedirect()
            ->assertSessionHas('status');
        $this->assertDatabaseCount('title_visits', 0);
    }

    public function test_recommendations_are_private_and_expired_visits_are_pruned(): void
    {
        $this->get(route('account.recommendations'))->assertRedirect(route('login'));
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $ownerMovie = Movie::factory()->create(['title' => 'Interés privado', 'poster_path' => 'movies/private.webp']);
        TitleVisit::factory()->create(['user_id' => $owner->id, 'media_id' => $ownerMovie->id, 'visited_at' => now()]);
        $expired = TitleVisit::factory()->create(['user_id' => $other->id, 'visited_at' => now()->subDays(31)]);

        $this->actingAs($other)->get(route('account.recommendations'))
            ->assertOk()
            ->assertSee('Recomendaciones personales')
            ->assertSee('noindex, follow');
        $this->artisan('recommendations:prune-visits')->assertSuccessful();
        $this->assertDatabaseMissing('title_visits', ['id' => $expired->id]);
        $this->assertDatabaseHas('title_visits', ['user_id' => $owner->id, 'media_id' => $ownerMovie->id]);
    }
}
