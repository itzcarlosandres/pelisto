<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\Series;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MediaRatingTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_when_rating_a_title(): void
    {
        $movie = Movie::factory()->create();

        $this->post(route('account.ratings.store', ['type' => 'movie', 'media' => $movie->id]), ['score' => 4])
            ->assertRedirect(route('login'));
    }

    public function test_user_can_create_and_update_own_movie_rating(): void
    {
        $user = User::factory()->create();
        $movie = Movie::factory()->create();

        $this->actingAs($user)->postJson(route('account.ratings.store', ['type' => 'movie', 'media' => $movie->id]), ['score' => 4])->assertOk()->assertJsonPath('score', 4)->assertJsonPath('count', 1);
        $this->actingAs($user)->postJson(route('account.ratings.store', ['type' => 'movie', 'media' => $movie->id]), ['score' => 2])->assertOk()->assertJsonPath('score', 2)->assertJsonPath('count', 1);

        $this->assertDatabaseHas('media_ratings', ['user_id' => $user->id, 'media_type' => 'movie', 'media_id' => $movie->id, 'score' => 2]);
        $this->assertDatabaseCount('media_ratings', 1);
    }

    public function test_ratings_are_isolated_per_user_and_support_series(): void
    {
        $series = Series::factory()->create();
        $firstUser = User::factory()->create();
        $secondUser = User::factory()->create();

        $this->actingAs($firstUser)->postJson(route('account.ratings.store', ['type' => 'series', 'media' => $series->id]), ['score' => 3])->assertOk();
        $this->actingAs($secondUser)->postJson(route('account.ratings.store', ['type' => 'series', 'media' => $series->id]), ['score' => 5])->assertOk()->assertJsonPath('count', 2);

        $this->assertDatabaseCount('media_ratings', 2);
    }

    public function test_rating_score_must_be_between_one_and_five(): void
    {
        $user = User::factory()->create();
        $movie = Movie::factory()->create();

        $this->actingAs($user)->postJson(route('account.ratings.store', ['type' => 'movie', 'media' => $movie->id]), ['score' => 6])->assertUnprocessable()->assertJsonValidationErrors('score');
    }

    public function test_user_and_community_ratings_appear_on_home_page_cover_cards(): void
    {
        $user = User::factory()->create();
        $movie = Movie::factory()->create(['title' => 'Pelicula Valorada', 'status' => 'published']);

        // User rates movie 5 stars
        $this->actingAs($user)->postJson(route('account.ratings.store', ['type' => 'movie', 'media' => $movie->id]), ['score' => 5])->assertOk();

        // When authenticated user views home page, their rating is visible on the card
        $this->actingAs($user)->get(route('home'))
            ->assertOk()
            ->assertSee('Tú: 5★')
            ->assertSee('Tú: 5/5');

        // When guest views home page, community average rating is visible
        auth()->logout();
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('5.0/5');
    }
}
