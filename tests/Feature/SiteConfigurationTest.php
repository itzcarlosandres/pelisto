<?php

namespace Tests\Feature;

use App\Filament\Pages\Settings;
use App\Filament\Resources\Movies\Pages\EditMovie;
use App\Filament\Resources\Series\Pages\EditSeries;
use App\Models\Episode;
use App\Models\Genre;
use App\Models\Movie;
use App\Models\Season;
use App\Models\Series;
use App\Models\Setting;
use App\Models\User;
use App\Services\LauncherReleaseService;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Testing\File;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class SiteConfigurationTest extends TestCase
{
    use RefreshDatabase;

    private function configure(array $values): void
    {
        app(SettingsService::class)->set('site', json_encode(array_replace(config('site'), $values), JSON_THROW_ON_ERROR));
    }

    #[TestWith(['identidad', 1])]
    #[TestWith(['seo', 2])]
    #[TestWith(['inicio', 3])]
    #[TestWith(['bienvenida', 4])]
    #[TestWith(['slider', 5])]
    #[TestWith(['peliculas', 6])]
    #[TestWith(['series', 7])]
    #[TestWith(['integraciones', 8])]
    #[TestWith(['descargas', 9])]
    public function test_readable_tab_links_open_the_requested_tab(string $tab, int $position): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->get('/admin/settings?tab='.$tab)->assertOk()->assertSee('activeTab: '.$position, false);
    }

    #[TestWith(['inicio'])]
    #[TestWith(['peliculas'])]
    #[TestWith(['integraciones'])]
    public function test_legacy_internal_tab_links_redirect_to_readable_links(string $tab): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->get('/admin/settings?tab='.urlencode($tab.'::data::tab'))->assertRedirect(route('filament.admin.pages.settings', ['tab' => $tab]));
    }

    public function test_manual_sections_retain_their_automatic_sort_value_when_saved(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $section = array_replace(config('site.home_sections.0'), ['type' => 'manual_movies', 'sort' => 'imdb']);
        $this->configure(['home_sections' => [$section]]);
        Livewire::test(Settings::class)->call('save')->assertHasNoFormErrors();
        $this->assertSame('imdb', app(SettingsService::class)->site()['home_sections'][0]['sort']);
    }

    public function test_home_section_summary_escapes_user_content(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->configure(['home_sections' => [array_replace(config('site.home_sections.0'), ['title' => '<script>unsafe()</script>'])]]);
        $this->get('/admin/settings?tab=inicio')->assertOk()->assertSee('&lt;script&gt;unsafe()&lt;/script&gt;', false)->assertDontSee('<script>unsafe()</script>', false);
    }

    public function test_non_admins_cannot_open_or_mount_settings(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => false]));
        $this->get('/admin/settings')->assertForbidden();
        Livewire::test(Settings::class)->assertForbidden();
    }

    public function test_settings_save_updates_the_public_identity_and_metadata_without_exposing_secrets(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        Livewire::test(Settings::class)->set('data.name', 'Cine Estudio')->set('data.brand_text', 'estudio.')->set('data.home_title', 'Descubre Estudio')->set('data.tmdb_api_key', 'secret-not-public')->call('save')->assertHasNoFormErrors();
        $this->get('/')->assertOk()->assertSee('estudio.')->assertSee('<title>Descubre Estudio</title>', false)->assertDontSee('secret-not-public');
        $this->assertSame('Cine Estudio', app(SettingsService::class)->site()['name']);
    }

    public function test_admins_can_save_an_icon_and_text_brand_used_by_the_public_site_and_admin_panel(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(Settings::class)
            ->set('data.brand_mode', 'icon_text')
            ->set('data.brand_icon', 'heroicon-o-film')
            ->set('data.brand_text', 'cine.')
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('icon_text', app(SettingsService::class)->site()['brand_mode']);
        $this->assertSame('heroicon-o-film', app(SettingsService::class)->site()['brand_icon']);
        $this->get('/')->assertOk()->assertSee('brand-mark--icon', false)->assertSee('cine.');

        auth()->logout();
        $this->get('/admin/login')->assertOk()->assertSee('brand-mark--admin', false)->assertSee('cine.');
    }

    public function test_invalid_brand_mode_and_icon_cannot_be_saved(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(Settings::class)
            ->set('data.brand_mode', 'untrusted')
            ->set('data.brand_icon', 'heroicon-o-not-a-real-icon')
            ->call('save')
            ->assertHasFormErrors(['brand_mode', 'brand_icon']);

        $this->assertDatabaseMissing('settings', ['key' => 'site']);
    }

    #[TestWith(['movies_per_page', 61])]
    #[TestWith(['series_per_page', 11])]
    #[TestWith(['movies_desktop', 9])]
    #[TestWith(['series_mobile', 0])]
    #[TestWith(['slider_interval', 4])]
    #[TestWith(['slider_count', 13])]
    public function test_invalid_limits_do_not_save_other_changes(string $field, int $value): void
    {
        $this->actingAs(User::factory()->admin()->create());
        Livewire::test(Settings::class)->set('data.name', 'No guardar')->set('data.'.$field, $value)->call('save')->assertHasFormErrors([$field]);
        $this->assertDatabaseMissing('settings', ['key' => 'site']);
    }

    public function test_unknown_template_variables_are_rejected(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        Livewire::test(Settings::class)->set('data.movie_template', '{titulo} {secreto}')->call('save')->assertHasFormErrors(['movie_template']);
        $this->assertDatabaseMissing('settings', ['key' => 'site']);
    }

    public function test_validation_limits_are_explained_in_spanish(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        Livewire::test(Settings::class)->set('data.movies_per_page', 61)->call('save')->assertHasFormErrors(['movies_per_page'])->assertSee('El valor máximo es 60.');
    }

    public function test_brand_uploads_are_stored_and_used_on_public_and_admin_pages(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->admin()->create());
        Livewire::test(Settings::class)->set('data.brand_mode', 'image')->set('data.logo_dark', UploadedFile::fake()->image('brand.png', 240, 80))->set('data.favicon', UploadedFile::fake()->image('favicon.png', 64, 64))->call('save')->assertHasNoFormErrors();
        $site = app(SettingsService::class)->site();
        Storage::disk('public')->assertExists($site['logo_dark']);
        $this->get('/')->assertOk()->assertSee(asset('storage/'.$site['logo_dark']), false)->assertSee(asset('storage/'.$site['favicon']), false);
        auth()->logout();
        $this->get('/admin/login')->assertOk()->assertSee(asset('storage/'.$site['logo_dark']), false);
    }

    public function test_switching_brand_mode_preserves_uploaded_logos(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(Settings::class)
            ->set('data.brand_mode', 'image')
            ->set('data.logo_dark', UploadedFile::fake()->image('brand.png', 240, 80))
            ->call('save')
            ->assertHasNoFormErrors();

        $logo = app(SettingsService::class)->site()['logo_dark'];

        Livewire::test(Settings::class)
            ->set('data.brand_mode', 'text')
            ->call('save')
            ->assertHasNoFormErrors();

        $site = app(SettingsService::class)->site();
        $this->assertSame($logo, $site['logo_dark']);
        Storage::disk('public')->assertExists($logo);
    }

    public function test_svg_cannot_be_uploaded_as_a_logo(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->admin()->create());
        Livewire::test(Settings::class)->set('data.logo_dark', UploadedFile::fake()->createWithContent('unsafe.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'))->call('save')->assertHasFormErrors(['logo_dark']);
        $this->assertDatabaseMissing('settings', ['key' => 'site']);
    }

    public function test_favicon_rejects_a_jpeg_even_when_it_has_a_png_filename(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->admin()->create());
        $image = UploadedFile::fake()->image('actual.jpg');
        $disguised = new class('favicon.png', $image->tempFile) extends File
        {
            public function getMimeType(): string
            {
                return (new \finfo(FILEINFO_MIME_TYPE))->file(stream_get_meta_data($this->tempFile)['uri']);
            }
        };
        Livewire::test(Settings::class)->set('data.favicon', $disguised)->call('save')->assertHasFormErrors(['favicon']);
        $this->assertDatabaseMissing('settings', ['key' => 'site']);
    }

    public function test_home_sections_respect_order_count_columns_and_visibility(): void
    {
        Movie::factory()->count(3)->create();
        $section = config('site.home_sections.0');
        $this->configure(['slider_enabled' => false, 'home_sections' => [array_replace($section, ['title' => 'Primera sección', 'count' => 1, 'desktop' => 3]), array_replace($section, ['title' => 'Oculta', 'enabled' => false]), array_replace($section, ['title' => 'Segunda sección', 'count' => 2])]]);
        $this->get('/')->assertOk()->assertSeeInOrder(['Primera sección', 'Segunda sección'])->assertDontSee('Oculta')->assertSee('--grid-desktop: 3', false)->assertViewHas('homeSections', fn ($sections): bool => $sections[0]['content']->count() === 1 && $sections[1]['content']->count() === 2);
    }

    public function test_discovery_section_respects_its_saved_position_and_visibility(): void
    {
        Movie::factory()->create(['poster_path' => '/poster-visible.jpg']);
        $movieSection = config('site.home_sections.0');
        $discovery = config('site.home_sections')[count(config('site.home_sections')) - 1];
        $this->configure([
            'slider_enabled' => false,
            'recommendations_enabled' => false,
            'home_sections' => [
                array_replace($movieSection, ['title' => 'Antes del selector']),
                array_replace($discovery, ['title' => 'Elige una historia']),
                array_replace($movieSection, ['title' => 'Después del selector']),
            ],
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSeeInOrder(['Antes del selector', 'Elige una historia', 'Después del selector']);

        $this->actingAs(User::factory()->admin()->create());
        Livewire::test(Settings::class)
            ->set('data.home_sections', [
                array_replace($movieSection, ['title' => 'Antes del selector']),
                array_replace($discovery, ['title' => 'Elige una historia', 'enabled' => false]),
                array_replace($movieSection, ['title' => 'Después del selector']),
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->get('/')->assertOk()->assertDontSee('Elige una historia');
    }

    public function test_manual_home_and_mixed_slider_preserve_order_and_exclude_drafts(): void
    {
        $first = Movie::factory()->create(['title' => 'Primera película']);
        $draft = Movie::factory()->draft()->create();
        $series = Series::create(['title' => 'Serie elegida', 'status' => 'published']);
        $entries = [['reference' => 'series:'.$series->id], ['reference' => 'movie:'.$draft->id], ['reference' => 'movie:'.$first->id]];
        $this->configure(['slider_mode' => 'manual', 'slider_items' => $entries, 'home_sections' => [array_replace(config('site.home_sections.0'), ['type' => 'manual_movies', 'items' => $entries])]]);
        $this->get('/')->assertOk()->assertDontSee($draft->title)->assertViewHas('heroSlides', fn ($slides): bool => $slides->pluck('title')->all() === ['Serie elegida', 'Primera película'])->assertViewHas('homeSections', fn ($sections): bool => $sections[0]['content']->pluck('id')->all() === [$first->id]);
    }

    public function test_catalog_defaults_apply_but_explicit_visitor_sort_wins(): void
    {
        Movie::factory()->count(13)->create();
        $this->configure(['movies_per_page' => 12, 'movies_sort' => 'title']);
        $this->get('/peliculas')->assertOk()->assertViewHas('movies', fn ($movies): bool => $movies->count() === 12)->assertViewHas('sort', 'title');
        $this->get('/peliculas?sort=imdb')->assertOk()->assertViewHas('sort', 'imdb');
    }

    public function test_series_catalog_and_recommendations_use_their_independent_limits(): void
    {
        $series = Series::create(['title' => 'Serie principal', 'status' => 'published']);
        foreach (range(1, 12) as $number) {
            Series::create(['title' => 'Serie '.$number, 'status' => 'published']);
        }
        $this->configure(['series_per_page' => 12, 'series_sort' => 'title', 'series_related' => 1]);
        $this->get('/series')->assertOk()->assertViewHas('seriesList', fn ($items): bool => $items->count() === 12)->assertViewHas('sort', 'title');
        $this->get(route('series.show', $series->slug))->assertOk()->assertViewHas('related', fn ($items): bool => $items->count() <= 1);
    }

    public function test_movie_recommendations_respect_the_configured_limit(): void
    {
        $movie = Movie::factory()->create();
        Movie::factory()->count(3)->create();
        $this->configure(['movies_related' => 1]);
        $this->get(route('movie.show', $movie->slug))->assertOk()->assertViewHas('related', fn ($items): bool => $items->count() === 1);
    }

    public function test_admins_can_save_individual_movie_and_series_seo_fields(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $movie = Movie::factory()->create();
        Livewire::test(EditMovie::class, ['record' => $movie->slug])->fillForm(['seo_title' => 'Título SEO de película', 'seo_description' => 'Descripción de película.'])->call('save')->assertHasNoFormErrors();
        $this->assertSame('Título SEO de película', $movie->fresh()->seo_title);
        $series = Series::create(['title' => 'Serie SEO', 'status' => 'published']);
        Livewire::test(EditSeries::class, ['record' => $series->slug])->fillForm(['seo_title' => 'Título SEO de serie', 'seo_description' => 'Descripción de serie.'])->call('save')->assertHasNoFormErrors();
        $this->assertSame('Título SEO de serie', $series->fresh()->seo_title);
        $this->get(route('series.show', $series->slug))->assertOk()->assertSee('<title>Título SEO de serie</title>', false)->assertSee('TVSeries');
    }

    public function test_seo_overrides_fall_back_per_field_and_render_only_one_metadata_set(): void
    {
        $movie = Movie::factory()->create(['title' => 'Historia', 'release_year' => 2024, 'synopsis' => 'Una historia real.', 'seo_title' => 'Título especial']);
        $this->configure(['movie_template' => '{titulo} {anio} {sitio}', 'name' => 'Estudio']);
        $response = $this->get(route('movie.show', $movie->slug))->assertOk()->assertSee('<title>Título especial</title>', false)->assertSee('content="Una historia real."', false);
        $this->assertSame(1, substr_count($response->getContent(), 'property="og:title"'));
        $movie->update(['seo_title' => null]);
        $this->get(route('movie.show', $movie->slug))->assertOk()->assertSee('<title>Historia 2024 Estudio</title>', false);
    }

    public function test_local_site_is_not_indexable_but_the_sitemap_can_be_previewed(): void
    {
        $this->get('/')->assertOk()->assertSee('content="noindex, follow"', false)->assertSee('"@type":"WebSite"', false);
        $this->get('/robots.txt')->assertOk()->assertSee("Disallow: /\n", false);

        $index = $this->get('/sitemap.xml')->assertOk()->streamedContent();
        $this->assertStringContainsString('<sitemap>', $index);
        $this->assertStringContainsString(route('seo.sitemap.content', ['section' => 'movies']), $index);

        $pages = $this->get(route('seo.sitemap.content', ['section' => 'pages']))->assertOk()->streamedContent();
        $this->assertStringContainsString(route('home'), $pages);
        $this->assertStringContainsString(route('membership.index'), $pages);
    }

    public function test_production_sitemap_only_lists_public_pages_and_global_opt_out_is_respected(): void
    {
        $this->app->instance('env', 'production');
        $published = Movie::factory()->create();
        $draft = Movie::factory()->draft()->create();
        $series = Series::create(['title' => 'Serie pública', 'status' => 'returning']);
        $season = Season::create(['series_id' => $series->id, 'season_number' => 1]);
        Season::create(['series_id' => $series->id, 'season_number' => 2]);
        $singleSeasonSeries = Series::create(['title' => 'Miniserie única', 'status' => 'ended']);
        Season::create(['series_id' => $singleSeasonSeries->id, 'season_number' => 1]);
        $episode = Episode::create(['series_id' => $series->id, 'season_id' => $season->id, 'episode_number' => 1, 'name' => 'Capítulo público']);
        $sitemap = $this->get('/sitemap.xml')->assertOk()->assertHeaderMissing('X-Robots-Tag');
        $this->assertStringContainsString(route('seo.sitemap.content', ['section' => 'episodes']), $sitemap->streamedContent());
        $moviesXml = $this->get(route('seo.sitemap.content', ['section' => 'movies']))->assertOk()->streamedContent();
        $seriesXml = $this->get(route('seo.sitemap.content', ['section' => 'series']))->assertOk()->streamedContent();
        $seasonsXml = $this->get(route('seo.sitemap.content', ['section' => 'seasons']))->assertOk()->streamedContent();
        $episodesXml = $this->get(route('seo.sitemap.content', ['section' => 'episodes']))->assertOk()->streamedContent();
        $this->assertStringContainsString(route('movie.show', $published->slug), $moviesXml);
        $this->assertStringContainsString('<lastmod>'.$published->updated_at->toAtomString().'</lastmod>', $moviesXml);
        $this->assertStringNotContainsString($draft->slug, $moviesXml);
        $this->assertStringContainsString(route('series.show', $series->slug), $seriesXml);
        $this->assertStringContainsString(route('series.seasons.show', ['series' => $series, 'season' => $season->season_number]), $seasonsXml);
        $this->assertStringNotContainsString(route('series.seasons.show', ['series' => $singleSeasonSeries, 'season' => 1]), $seasonsXml);
        $this->get(route('series.seasons.show', ['series' => $singleSeasonSeries, 'season' => 1]))
            ->assertOk()
            ->assertSee('rel="canonical" href="'.route('series.show', $singleSeasonSeries).'"', false);
        $this->assertStringContainsString(route('series.episodes.show', ['series' => $series, 'season' => $season->season_number, 'episode' => $episode->episode_number]), $episodesXml);
        $this->assertStringNotContainsString('/admin', $episodesXml);
        $this->configure(['indexable' => false]);
        $this->assertStringNotContainsString('<sitemap>', $this->get('/sitemap.xml')->streamedContent());
    }

    public function test_filtered_catalog_is_noindex_with_a_clean_canonical(): void
    {
        $this->app->instance('env', 'production');
        $this->get('/peliculas?q=ejemplo')->assertOk()->assertSee('content="noindex, follow"', false)->assertSee('rel="canonical" href="'.url('/peliculas').'"', false);
        $this->get('/robots.txt')
            ->assertOk()
            ->assertDontSee('Disallow: /peliculas?*', false)
            ->assertDontSee('Disallow: /series?*', false)
            ->assertDontSee('Disallow: /descargas/', false)
            ->assertSee('Disallow: /admin', false);
    }

    public function test_hot_badge_appears_on_top_viewed_or_downloaded_titles(): void
    {
        Cache::forget('catalog.hot_ids');

        $hotByViews = Movie::factory()->create(['title' => 'Película Muy Vista', 'views_count' => 100]);
        $hotByDownloads = Movie::factory()->create(['title' => 'Película Muy Descargada', 'views_count' => 5]);
        $hotByDownloads->torrents()->create([
            'quality' => '1080p',
            'magnet_link' => 'magnet:?xt=urn:btih:aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa',
            'downloads_count' => 20,
        ]);
        $belowThreshold = Movie::factory()->create(['title' => 'Película Normal', 'views_count' => 99]);
        $belowThreshold->torrents()->create([
            'quality' => '1080p',
            'magnet_link' => 'magnet:?xt=urn:btih:bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb',
            'downloads_count' => 19,
        ]);
        $expiredHot = Movie::factory()->create([
            'title' => 'Película Expirada',
            'views_count' => 500,
            'hot_until' => now()->subMinute(),
        ]);

        $response = $this->get('/peliculas')->assertOk();
        $response->assertSee($hotByViews->title);
        $response->assertSee($hotByDownloads->title);
        $response->assertSee($belowThreshold->title);
        $response->assertSee($expiredHot->title);
        $this->assertSame(2, substr_count($response->getContent(), 'poster-card__pill--hot'));
    }

    public function test_pwa_manifest_returns_valid_json_with_icons(): void
    {
        $this->get('/manifest.webmanifest')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/manifest+json; charset=UTF-8')
            ->assertJsonPath('display', 'standalone')
            ->assertJsonCount(2, 'icons');

        $this->configure(['favicon' => 'site-assets/custom-fav.png']);
        $this->get('/manifest.webmanifest')
            ->assertOk()
            ->assertJsonPath('icons.0.src', asset('storage/site-assets/custom-fav.png'));

        $this->configure(['pwa_icon' => 'site-assets/custom-pwa.png']);
        $this->get('/manifest.webmanifest')
            ->assertOk()
            ->assertJsonPath('icons.0.src', asset('storage/site-assets/custom-pwa.png'));
    }

    public function test_publishing_movie_auto_fulfills_matching_content_request_and_notifies_user(): void
    {
        $user = User::factory()->create();
        $contentRequest = $user->contentRequests()->create([
            'type' => 'movie',
            'tmdb_id' => 987654,
            'title' => 'Película Solicitada',
            'year' => 2026,
            'status' => 'pending',
        ]);

        $movie = Movie::factory()->create([
            'tmdb_id' => 987654,
            'title' => 'Película Solicitada',
            'release_year' => 2026,
            'status' => 'published',
        ]);

        $contentRequest->refresh();
        $this->assertSame('available', $contentRequest->status);
        $this->assertSame($movie->id, $contentRequest->available_id);
        $this->assertSame(1, $user->notifications()->count());

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertSee('user-menu__notif-dot')
            ->assertSee('user-menu__badge');
    }

    public function test_official_launcher_page_renders_with_version_and_download_link(): void
    {
        Cache::forget(LauncherReleaseService::CACHE_KEY);
        Http::fake([
            'api.github.com/*' => Http::response([
                'tag_name' => 'v0.2.5',
                'html_url' => 'https://github.com/itzcarlosandres/pelismaratonlauncher/releases/tag/v0.2.5',
                'body' => 'Nueva versión v0.2.5',
                'assets' => [
                    [
                        'name' => 'PelisMaraton_0.2.5_x64-setup.exe',
                        'browser_download_url' => 'https://github.com/itzcarlosandres/pelismaratonlauncher/releases/download/v0.2.5/PelisMaraton_0.2.5_x64-setup.exe',
                    ],
                    [
                        'name' => 'PelisMaraton_0.2.5_aarch64.dmg',
                        'browser_download_url' => 'https://github.com/itzcarlosandres/pelismaratonlauncher/releases/download/v0.2.5/PelisMaraton_0.2.5_aarch64.dmg',
                    ],
                    [
                        'name' => 'PelisMaraton_0.2.5_amd64.AppImage',
                        'browser_download_url' => 'https://github.com/itzcarlosandres/pelismaratonlauncher/releases/download/v0.2.5/PelisMaraton_0.2.5_amd64.AppImage',
                    ],
                ],
            ], 200),
        ]);

        $this->get('/launcher')
            ->assertOk()
            ->assertSee('v0.2.5')
            ->assertSee('PelisMaraton_0.2.5_x64-setup.exe')
            ->assertSee('PelisMaraton_0.2.5_aarch64.dmg')
            ->assertSee('PelisMaraton_0.2.5_amd64.AppImage')
            ->assertSee('launcher-home.png');

        $this->getJson('/api/v1/launcher/version')
            ->assertOk()
            ->assertJsonPath('version', '0.2.5')
            ->assertJsonPath('download_url', 'https://github.com/itzcarlosandres/pelismaratonlauncher/releases/download/v0.2.5/PelisMaraton_0.2.5_x64-setup.exe');
    }

    public function test_setting_batches_roll_back_without_invalidating_the_cache_on_failure(): void
    {
        app(SettingsService::class)->set('site', '{"name":"Antes"}');
        Cache::put('app.settings', ['site' => '{"name":"Antes"}']);
        Setting::saving(function (Setting $setting): void {
            if ($setting->key === 'tmdb_api_key') {
                throw new \RuntimeException('Simulated write failure');
            }
        });
        try {
            app(SettingsService::class)->setMany(['site' => '{"name":"Después"}', 'tmdb_api_key' => 'key']);
            $this->fail('The write must fail.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Simulated write failure', $exception->getMessage());
        }
        $this->assertDatabaseHas('settings', ['key' => 'site', 'value' => '{"name":"Antes"}']);
        $this->assertSame(['site' => '{"name":"Antes"}'], Cache::get('app.settings'));
    }

    public function test_api_catalog_exposes_hot_badge_and_documentales_filter(): void
    {
        Cache::forget('catalog.hot_ids');

        $docGenre = Genre::create(['name' => 'Documental', 'slug' => 'documental']);
        $actionGenre = Genre::create(['name' => 'Acción', 'slug' => 'accion']);

        $docMovie = Movie::factory()->create(['title' => 'Planeta Azul', 'views_count' => 120]);
        $docMovie->genres()->attach($docGenre);

        $actionMovie = Movie::factory()->create(['title' => 'Misión Rápida', 'views_count' => 10]);
        $actionMovie->genres()->attach($actionGenre);

        $this->getJson('/api/v1/catalog?type=documentales')
            ->assertOk()
            ->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.id', $docMovie->id)
            ->assertJsonPath('items.0.is_hot', true);

        $this->getJson('/api/v1/catalog?type=movies')
            ->assertOk()
            ->assertJsonCount(2, 'items')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.last_page', 1);

        $this->getJson('/api/v1/catalog?type=movies&limit=1&page=2')
            ->assertOk()
            ->assertJsonCount(1, 'items')
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('meta.has_more', false);
    }
}
