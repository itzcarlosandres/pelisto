<?php

namespace Database\Factories;

use App\Models\MediaRating;
use App\Models\Movie;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MediaRating>
 */
class MediaRatingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'media_type' => 'movie',
            'media_id' => Movie::factory(),
            'score' => fake()->numberBetween(1, 5),
        ];
    }
}
