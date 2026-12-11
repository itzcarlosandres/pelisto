<?php

namespace Database\Seeders;

use App\Models\Quality;
use Illuminate\Database\Seeder;

class QualitySeeder extends Seeder
{
    public function run(): void
    {
        $qualities = [
            [
                'name' => '2160p 4K',
                'slug' => '2160p-4k',
                'badge_color' => 'warning',
                'resolution' => '3840x2160',
                'description' => 'Ultra HD 4K (2160p), máxima resolución y detalle.',
                'sort_order' => 10,
                'is_active' => true,
            ],
            [
                'name' => '1080p',
                'slug' => '1080p',
                'badge_color' => 'success',
                'resolution' => '1920x1080',
                'description' => 'Full High Definition (1080p), estándar recomendado.',
                'sort_order' => 20,
                'is_active' => true,
            ],
            [
                'name' => '720p',
                'slug' => '720p',
                'badge_color' => 'info',
                'resolution' => '1280x720',
                'description' => 'High Definition (720p), peso ligero y buena calidad.',
                'sort_order' => 30,
                'is_active' => true,
            ],
            [
                'name' => 'WEB-DL',
                'slug' => 'web-dl',
                'badge_color' => 'primary',
                'resolution' => 'Variable',
                'description' => 'Ripeo directo de servicios streaming oficiales.',
                'sort_order' => 40,
                'is_active' => true,
            ],
            [
                'name' => 'BDRip',
                'slug' => 'bdrip',
                'badge_color' => 'gray',
                'resolution' => 'Variable',
                'description' => 'Ripeo comprimido de Blu-Ray original.',
                'sort_order' => 50,
                'is_active' => true,
            ],
            [
                'name' => 'HDRip',
                'slug' => 'hdrip',
                'badge_color' => 'purple',
                'resolution' => 'Variable',
                'description' => 'Ripeo digital en alta definición.',
                'sort_order' => 60,
                'is_active' => true,
            ],
            [
                'name' => 'DVDRip',
                'slug' => 'dvdrip',
                'badge_color' => 'secondary',
                'resolution' => 'Variable',
                'description' => 'Ripeo de DVD, calidad estándar y peso contenido.',
                'sort_order' => 70,
                'is_active' => true,
            ],
            [
                'name' => 'HDTV',
                'slug' => 'hdtv',
                'badge_color' => 'info',
                'resolution' => 'Variable',
                'description' => 'Grabación de emisión en alta definición.',
                'sort_order' => 80,
                'is_active' => true,
            ],
            [
                'name' => 'CAM-Rip',
                'slug' => 'cam-rip',
                'badge_color' => 'danger',
                'resolution' => 'Variable',
                'description' => 'Grabación de cine (baja calidad).',
                'sort_order' => 90,
                'is_active' => true,
            ],
        ];

        foreach ($qualities as $q) {
            Quality::updateOrCreate(['name' => $q['name']], $q);
        }
    }
}
