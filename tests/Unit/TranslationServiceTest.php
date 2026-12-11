<?php

namespace Tests\Unit;

use App\Services\TranslationService;
use Tests\TestCase;

class TranslationServiceTest extends TestCase
{
    public function test_translates_known_terms(): void
    {
        $service = app(TranslationService::class);

        $this->assertEquals('Piloto', $service->toSpanish('Pilot'));
        $this->assertEquals('Final de temporada', $service->toSpanish('Season Finale'));
        $this->assertNull($service->toSpanish(null));
        $this->assertEquals('', $service->toSpanish(''));
    }

    public function test_preserves_spanish_text(): void
    {
        $service = app(TranslationService::class);
        $spanishText = 'Walter White es un profesor de química que descubre que tiene cáncer de pulmón.';

        $this->assertEquals($spanishText, $service->toSpanish($spanishText));
    }

    public function test_translates_english_synopsis_to_spanish(): void
    {
        $service = app(TranslationService::class);
        $englishText = 'A high school chemistry teacher diagnosed with inoperable lung cancer turns to manufacturing and selling methamphetamine.';

        $translated = $service->toSpanish($englishText);

        $this->assertNotEmpty($translated);
        $this->assertNotEquals($englishText, $translated);
        $this->assertTrue(
            str_contains(strtolower($translated), 'profesor') ||
            str_contains(strtolower($translated), 'maestro') ||
            str_contains(strtolower($translated), 'química') ||
            str_contains(strtolower($translated), 'cáncer')
        );
    }
}
