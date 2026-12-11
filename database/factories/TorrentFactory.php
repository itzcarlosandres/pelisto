<?php

namespace Database\Factories;

use App\Models\Movie;
use App\Models\Torrent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Torrent>
 */
class TorrentFactory extends Factory
{
    protected $model = Torrent::class;

    public function definition(): array
    {
        $infoHash = bin2hex(random_bytes(20));

        return [
            'movie_id' => Movie::factory(),
            'quality' => $this->faker->randomElement(['720p', '1080p', '2160p 4K', 'WEB-DL', 'BDRip']),
            'codec' => $this->faker->randomElement(['x264', 'x265 HEVC', 'AV1']),
            'audio_languages' => ['lat', 'cas', 'eng'],
            'subtitles' => ['Español', 'Inglés'],
            'file_size' => $this->faker->numberBetween(2, 60).'.'.$this->faker->numberBetween(0, 9).' GB',
            'file_size_bytes' => $this->faker->numberBetween(2, 60) * 1024 * 1024 * 1024,
            'magnet_link' => 'magnet:?xt=urn:btih:'.$infoHash.'&dn='.$this->faker->slug(),
            'info_hash' => $infoHash,
            'seeders_count' => $this->faker->numberBetween(0, 500),
            'leechers_count' => $this->faker->numberBetween(0, 100),
            'downloads_count' => $this->faker->numberBetween(0, 5000),
            'is_verified' => true,
        ];
    }
}
