<?php

namespace Database\Factories;

use App\Models\Movie;
use App\Models\SavedTitle;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SavedTitle>
 */
class SavedTitleFactory extends Factory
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
        ];
    }
}
