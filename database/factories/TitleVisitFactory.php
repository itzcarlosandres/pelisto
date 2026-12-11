<?php

namespace Database\Factories;

use App\Models\Movie;
use App\Models\TitleVisit;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TitleVisit>
 */
class TitleVisitFactory extends Factory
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
            'visited_at' => now(),
        ];
    }
}
