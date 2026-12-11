<?php

namespace Tests\Unit;

use App\Services\MediaNormalizer;
use Tests\TestCase;

class MediaNormalizerTest extends TestCase
{
    public function test_it_normalizes_quality_names_to_the_catalog_vocabulary(): void
    {
        $normalizer = new MediaNormalizer;

        $this->assertSame('2160p 4K', $normalizer->normalizeQuality('4K'));
        $this->assertSame('2160p 4K', $normalizer->normalizeQuality('UHD'));
        $this->assertSame('1080p', $normalizer->normalizeQuality('BluRay-1080p'));
        $this->assertSame('1080p', $normalizer->normalizeQuality('MicroHD-1080p'));
        $this->assertSame('720p', $normalizer->normalizeQuality('720p'));
        $this->assertSame('WEB-DL', $normalizer->normalizeQuality('WEB-DL'));
        $this->assertSame('BDRip', $normalizer->normalizeQuality('BDRip'));
        $this->assertSame('HDRip', $normalizer->normalizeQuality('HDRip'));
        $this->assertSame('DVDRip', $normalizer->normalizeQuality('DVDRip'));
        $this->assertSame('HDTV', $normalizer->normalizeQuality('HDTV'));
        $this->assertSame('CAM-Rip', $normalizer->normalizeQuality('CAM'));
    }

    public function test_it_falls_back_to_1080p_for_unknown_or_empty_values(): void
    {
        $normalizer = new MediaNormalizer;

        $this->assertSame('1080p', $normalizer->normalizeQuality('desconocida'));
        $this->assertSame('1080p', $normalizer->normalizeQuality(''));
    }

    public function test_it_normalizes_audio_language_names_to_codes(): void
    {
        $normalizer = new MediaNormalizer;

        $this->assertSame('cas', $normalizer->normalizeAudioLanguage('Castellano'));
        $this->assertSame('lat', $normalizer->normalizeAudioLanguage('Español latino'));
        $this->assertSame('eng', $normalizer->normalizeAudioLanguage('Inglés'));
        $this->assertSame('eng', $normalizer->normalizeAudioLanguage('ENG'));
        $this->assertNull($normalizer->normalizeAudioLanguage('Klingon'));
    }

    public function test_it_normalizes_language_lists_removing_duplicates_and_unknown_values(): void
    {
        $normalizer = new MediaNormalizer;

        $this->assertSame(
            ['cas', 'lat', 'eng'],
            $normalizer->normalizeAudioLanguages(['Castellano', 'lat', 'Español latino', 'Klingon', 'Inglés', 'cas']),
        );
    }
}
