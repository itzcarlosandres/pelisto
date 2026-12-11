<?php

namespace Database\Seeders;

use App\Models\Episode;
use App\Models\Genre;
use App\Models\Season;
use App\Models\Series;
use App\Models\Torrent;
use Illuminate\Database\Seeder;

class SeriesSeeder extends Seeder
{
    public function run(): void
    {
        $drama = Genre::firstOrCreate(['slug' => 'drama'], ['name' => 'Drama', 'badge_color' => 'purple']);
        $crimen = Genre::firstOrCreate(['slug' => 'crimen'], ['name' => 'Crimen', 'badge_color' => 'danger']);
        $scifi = Genre::firstOrCreate(['slug' => 'ciencia-ficcion'], ['name' => 'Ciencia Ficción', 'badge_color' => 'info']);

        // 1. Breaking Bad
        $breakingBad = Series::firstOrCreate(
            ['slug' => 'breaking-bad-2008'],
            [
                'title' => 'Breaking Bad',
                'original_title' => 'Breaking Bad',
                'synopsis' => 'Un profesor de química de secundaria diagnosticado con cáncer de pulmón inoperable recurre a la fabricación y venta de metanfetamina con un exalumno para asegurar el futuro financiero de su familia.',
                'first_air_year' => 2008,
                'end_year' => 2013,
                'status' => 'ended',
                'tmdb_id' => 1396,
                'imdb_id' => 'tt0903747',
                'rating_tmdb' => 8.9,
                'imdb_rating' => 9.5,
                'number_of_seasons' => 5,
                'number_of_episodes' => 62,
                'views_count' => 1420,
                'is_featured' => true,
            ]
        );
        $breakingBad->genres()->syncWithoutDetaching([$drama->id, $crimen->id]);

        $bbSeason1 = Season::firstOrCreate(
            ['series_id' => $breakingBad->id, 'season_number' => 1],
            ['name' => 'Temporada 1', 'episode_count' => 7, 'air_date' => '2008-01-20']
        );

        Torrent::firstOrCreate(
            ['series_id' => $breakingBad->id, 'season_id' => $bbSeason1->id, 'quality' => '1080p'],
            [
                'codec' => 'x265 HEVC',
                'audio_languages' => ['Latino', 'Castellano', 'Inglés'],
                'subtitles' => ['Español', 'Inglés'],
                'file_size' => '8.4 GB',
                'magnet_link' => 'magnet:?xt=urn:btih:bb_s01_1080p_sample',
                'is_verified' => true,
                'downloads_count' => 340,
            ]
        );

        $bbEp1 = Episode::firstOrCreate(
            ['series_id' => $breakingBad->id, 'season_id' => $bbSeason1->id, 'episode_number' => 1],
            [
                'name' => 'Piloto (Principio del fin)',
                'overview' => 'Walter White, un profesor de química diagnosticado de cáncer terminal, decide asociarse con Jesse Pinkman.',
                'duration_minutes' => 58,
                'rating_tmdb' => 8.6,
                'air_date' => '2008-01-20',
            ]
        );

        Torrent::firstOrCreate(
            ['series_id' => $breakingBad->id, 'season_id' => $bbSeason1->id, 'episode_id' => $bbEp1->id, 'quality' => '1080p'],
            [
                'codec' => 'x264',
                'audio_languages' => ['Latino', 'Inglés'],
                'file_size' => '1.2 GB',
                'magnet_link' => 'magnet:?xt=urn:btih:bb_s01e01_sample',
                'is_verified' => true,
                'downloads_count' => 125,
            ]
        );

        // 2. Stranger Things
        $strangerThings = Series::firstOrCreate(
            ['slug' => 'stranger-things-2016'],
            [
                'title' => 'Stranger Things',
                'original_title' => 'Stranger Things',
                'synopsis' => 'Cuando un niño desaparece misteriosamente, un pequeño pueblo descubre un misterio que involucra experimentos secretos, fuerzas sobrenaturales aterradoras y una extraña niña.',
                'first_air_year' => 2016,
                'end_year' => 2025,
                'status' => 'returning',
                'tmdb_id' => 66732,
                'imdb_id' => 'tt4574334',
                'rating_tmdb' => 8.6,
                'imdb_rating' => 8.7,
                'number_of_seasons' => 4,
                'number_of_episodes' => 34,
                'views_count' => 2180,
                'is_featured' => true,
            ]
        );
        $strangerThings->genres()->syncWithoutDetaching([$drama->id, $scifi->id]);

        $stSeason1 = Season::firstOrCreate(
            ['series_id' => $strangerThings->id, 'season_number' => 1],
            ['name' => 'Temporada 1', 'episode_count' => 8, 'air_date' => '2016-07-15']
        );

        Torrent::firstOrCreate(
            ['series_id' => $strangerThings->id, 'season_id' => $stSeason1->id, 'quality' => '2160p 4K'],
            [
                'codec' => 'x265 HEVC',
                'audio_languages' => ['Latino', 'Castellano', 'Inglés'],
                'subtitles' => ['Español', 'Inglés'],
                'file_size' => '18.5 GB',
                'magnet_link' => 'magnet:?xt=urn:btih:st_s01_4k_sample',
                'is_verified' => true,
                'downloads_count' => 560,
            ]
        );
    }
}
