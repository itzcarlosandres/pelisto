<?php

namespace Database\Factories;

use App\Models\ContentRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContentRequest>
 */
class ContentRequestFactory extends Factory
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
            'type' => 'movie',
            'title' => fake()->unique()->sentence(3),
            'year' => 2025,
            'status' => 'pending',
        ];
    }
}
