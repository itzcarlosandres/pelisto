<?php

namespace Database\Factories;

use App\Models\Movie;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Movie>
 */
class MovieFactory extends Factory
{
    protected $model = Movie::class;

    public function definition(): array
    {
        $title = ucwords($this->faker->unique()->words(3, true));

        return [
            'title' => $title,
            'original_title' => $title,
            'slug' => Str::slug($title).'-'.$this->faker->unique()->numberBetween(1970, 2024),
            'synopsis' => $this->faker->paragraph(),
            'release_year' => $this->faker->numberBetween(1970, 2024),
            'duration_minutes' => $this->faker->numberBetween(80, 180),
            'tmdb_id' => $this->faker->unique()->numberBetween(1, 900000),
            'imdb_id' => 'tt'.str_pad((string) $this->faker->unique()->numberBetween(1, 9999999), 7, '0', STR_PAD_LEFT),
            'poster_path' => null,
            'backdrop_path' => null,
            'trailer_youtube_id' => Str::random(11),
            'rating_tmdb' => $this->faker->randomFloat(1, 1, 10),
            'imdb_rating' => $this->faker->randomFloat(1, 1, 10),
            'views_count' => $this->faker->numberBetween(0, 10000),
            'is_featured' => false,
            'status' => 'published',
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (): array => ['status' => 'draft']);
    }

    public function featured(): static
    {
        return $this->state(fn (): array => ['is_featured' => true]);
    }
}
