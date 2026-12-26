<?php

namespace Tests\Feature;

use App\Filament\Pages\TelegramSettings;
use App\Jobs\PublishToTelegramJob;
use App\Models\Movie;
use App\Models\User;
use App\Services\SettingsService;
use App\Services\TelegramPublisherService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class TelegramPublisherTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_verifies_telegram_bot_and_channel_connection(): void
    {
        Http::fake([
            'https://api.telegram.org/bot*/getMe' => Http::response([
                'ok' => true,
                'result' => ['username' => 'pelismaraton_bot'],
            ]),
            'https://api.telegram.org/bot*/getChat*' => Http::response([
                'ok' => true,
                'result' => ['title' => 'PelisMaraton Oficial'],
            ]),
        ]);

        $service = app(TelegramPublisherService::class);
        $result = $service->testConnection('123456:ABC', '@pelismaraton');

        $this->assertTrue($result['ok']);
        $this->assertSame('pelismaraton_bot', $result['bot_username']);
        $this->assertStringContainsString('PelisMaraton Oficial', $result['message']);
    }

    public function test_it_dispatches_pending_movie_and_respects_daily_limit(): void
    {
        Queue::fake();

        Http::fake([
            'https://api.telegram.org/bot*/sendMessage' => Http::response([
                'ok' => true,
                'result' => ['message_id' => 99],
            ]),
        ]);

        $settings = app(SettingsService::class);
        $settings->setMany([
            'telegram_bot_token' => '123456:ABC',
            'telegram_channel_id' => '@pelismaraton',
            'telegram_autopilot_enabled' => '1',
            'telegram_daily_limit' => '1',
        ]);

        $movie1 = Movie::factory()->create(['title' => 'Primera Película', 'status' => 'published', 'poster_path' => null]);
        $movie2 = Movie::factory()->create(['title' => 'Segunda Película', 'status' => 'published', 'poster_path' => null]);

        $service = app(TelegramPublisherService::class);

        $first = $service->dispatchNext();
        $this->assertTrue($first['dispatched']);
        $this->assertNotNull($movie1->fresh()->telegram_sent_at ?: $movie2->fresh()->telegram_sent_at);

        $second = $service->dispatchNext();
        $this->assertFalse($second['dispatched']);
        $this->assertStringContainsString('límite máximo diario', $second['message']);
    }

    public function test_it_respects_configured_dispatch_interval(): void
    {
        Queue::fake();

        Http::fake([
            'https://api.telegram.org/bot*/sendMessage' => Http::response([
                'ok' => true,
                'result' => ['message_id' => 101],
            ]),
        ]);

        $settings = app(SettingsService::class);
        $settings->setMany([
            'telegram_bot_token' => '123456:ABC',
            'telegram_channel_id' => '@pelismaraton',
            'telegram_autopilot_enabled' => '1',
            'telegram_interval_minutes' => '15',
            'telegram_daily_limit' => '0',
        ]);

        Movie::factory()->create(['title' => 'Película A', 'status' => 'published', 'poster_path' => null]);
        Movie::factory()->create(['title' => 'Película B', 'status' => 'published', 'poster_path' => null]);

        $service = app(TelegramPublisherService::class);

        $first = $service->dispatchNext();
        $this->assertTrue($first['dispatched']);

        $second = $service->dispatchNext();
        $this->assertFalse($second['dispatched']);
        $this->assertStringContainsString('15 min', $second['message']);

        $forced = $service->dispatchNext(ignoreAutopilot: true, ignoreDailyLimit: true);
        $this->assertTrue($forced['dispatched']);
    }

    public function test_it_renders_message_variables_safely(): void
    {
        $movie = Movie::factory()->create([
            'title' => 'Dune & Part Two',
            'release_year' => 2024,
            'status' => 'published',
        ]);

        $service = app(TelegramPublisherService::class);
        $rendered = $service->renderMessage($movie, '<b>{title}</b> ({type}) - {year} {url}');

        $this->assertStringContainsString('Dune &amp; Part Two', $rendered);
        $this->assertStringContainsString('(Película)', $rendered);
        $this->assertStringContainsString('2024', $rendered);
    }

    public function test_only_admins_can_access_telegram_settings_page(): void
    {
        $user = User::factory()->create(['is_admin' => false]);
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($user)
            ->get(TelegramSettings::getUrl())
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(TelegramSettings::getUrl())
            ->assertOk();
    }

    public function test_publishing_movie_dispatches_instant_telegram_job_when_autopilot_enabled(): void
    {
        Queue::fake();

        app(SettingsService::class)->set('telegram_autopilot_enabled', '1');

        $movie = Movie::create([
            'title' => 'Estreno Instantáneo',
            'slug' => 'estreno-instantaneo',
            'status' => 'published',
        ]);

        Queue::assertPushed(PublishToTelegramJob::class, function (PublishToTelegramJob $job) use ($movie): bool {
            return $job->modelClass === Movie::class && $job->modelId === $movie->id;
        });
    }
}
