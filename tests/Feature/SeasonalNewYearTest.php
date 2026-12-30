<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class SeasonalNewYearTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_new_year_welcome_activates_on_dec_30_through_jan_1_and_stops_on_jan_2(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 29, 15, 0, 0));
        $this->get('/')
            ->assertOk()
            ->assertSee('xmas-snow-canvas')
            ->assertDontSee('ny-welcome-modal');

        Carbon::setTestNow(Carbon::create(2026, 12, 30, 15, 0, 0));
        $this->get('/')
            ->assertOk()
            ->assertDontSee('xmas-snow-canvas')
            ->assertSee('ny-floating-pill')
            ->assertSee('ny-welcome-modal')
            ->assertSee('¡Se acerca el 2027!');

        Carbon::setTestNow(Carbon::create(2026, 12, 31, 18, 0, 0));
        $this->get('/')
            ->assertOk()
            ->assertDontSee('xmas-snow-canvas')
            ->assertSee('ny-welcome-modal')
            ->assertSee('ny-floating-pill')
            ->assertSee('¡Se acerca el 2027!');

        Carbon::setTestNow(Carbon::create(2027, 1, 1, 0, 15, 0));
        $this->get('/')
            ->assertOk()
            ->assertDontSee('xmas-snow-canvas')
            ->assertSee('ny-welcome-modal')
            ->assertSee('¡Feliz Año Nuevo 2027!');

        Carbon::setTestNow(Carbon::create(2027, 1, 2, 0, 0, 1));
        $this->get('/')
            ->assertOk()
            ->assertDontSee('xmas-snow-canvas')
            ->assertDontSee('ny-welcome-modal');
    }
}
