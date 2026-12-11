<?php

namespace Database\Factories;

use App\Models\Report;
use App\Models\Torrent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Report>
 */
class ReportFactory extends Factory
{
    protected $model = Report::class;

    public function definition(): array
    {
        return [
            'torrent_id' => Torrent::factory(),
            'user_ip' => $this->faker->ipv4(),
            'reason' => $this->faker->randomElement(['dead_link', 'fake', 'bad_audio', 'wrong_movie']),
            'comment' => $this->faker->sentence(),
            'status' => 'pending',
        ];
    }

    public function resolved(): static
    {
        return $this->state(fn (): array => ['status' => 'resolved']);
    }
}
