<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\Series;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ViewCounterTest extends TestCase
{
    use RefreshDatabase;

    public function test_repeated_visits_from_the_same_visitor_count_once(): void
    {
        $movie = Movie::factory()->create(['status' => 'published', 'views_count' => 0]);

        $this->get(route('movie.show', $movie->slug))->assertOk();
        $this->get(route('movie.show', $movie->slug))->assertOk();
        $this->get(route('movie.show', $movie->slug))->assertOk();

        $this->assertSame(1, $movie->refresh()->views_count);
    }

    public function test_different_visitors_are_counted_separately(): void
    {
        $movie = Movie::factory()->create(['status' => 'published', 'views_count' => 0]);

        $this->get(route('movie.show', $movie->slug))->assertOk();
        $this->withHeader('User-Agent', 'OtroNavegador/2.0')
            ->get(route('movie.show', $movie->slug))
            ->assertOk();

        $this->assertSame(2, $movie->refresh()->views_count);
    }

    public function test_series_views_are_deduplicated_too(): void
    {
        $series = Series::factory()->create(['status' => 'published', 'views_count' => 0]);

        $this->get(route('series.show', $series->slug))->assertOk();
        $this->get(route('series.show', $series->slug))->assertOk();

        $this->assertSame(1, $series->refresh()->views_count);
    }
}
