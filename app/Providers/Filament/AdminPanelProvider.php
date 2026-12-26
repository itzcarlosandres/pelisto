<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Dashboard;
use App\Filament\Widgets\CatalogOverview;
use App\Filament\Widgets\DashboardHighlights;
use App\Filament\Widgets\SiteTrafficBreakdownWidget;
use App\Filament\Widgets\SiteVisitsChartWidget;
use App\Models\Movie;
use App\Services\SettingsService;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->login()
            ->brandName(fn () => view('components.brand-mark', ['site' => app(SettingsService::class)->site(), 'admin' => true]))
            ->brandLogo(function (): ?string {
                $site = app(SettingsService::class)->site();

                return $site['brand_mode'] === 'image'
                    ? app(SettingsService::class)->imageUrl($site['logo_light'] ?: $site['logo_dark'])
                    : null;
            })
            ->darkModeBrandLogo(function (): ?string {
                $site = app(SettingsService::class)->site();

                return $site['brand_mode'] === 'image'
                    ? app(SettingsService::class)->imageUrl($site['logo_dark'] ?: $site['logo_light'])
                    : null;
            })
            ->favicon(fn (): ?string => app(SettingsService::class)->imageUrl(app(SettingsService::class)->site()['favicon']))
            ->colors(fn (): array => [
                'primary' => Color::hex(app(SettingsService::class)->site()['admin_primary_color'] ?? '#6366f1'),
            ])
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_BEFORE,
                fn (): string => view('filament.components.public-site-link')->render(),
            )
            ->renderHook(
                PanelsRenderHook::SIMPLE_LAYOUT_START,
                fn (): string => view('filament.components.auth-cinema-backdrop', [
                    'posters' => Movie::query()
                        ->published()
                        ->whereNotNull('poster_path')
                        ->where('poster_path', '!=', '')
                        ->latest('updated_at')
                        ->limit(18)
                        ->get(),
                ])->render(),
            )
            ->renderHook(
                PanelsRenderHook::AUTH_LOGIN_FORM_BEFORE,
                fn (): string => view('filament.components.auth-login-intro')->render(),
            )
            ->databaseNotifications()
            ->databaseNotificationsPolling('30s')
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->navigationGroups([
                'Herramientas',
                'Comunidad',
                'Catálogo',
                'Moderación',
                'Sistema',
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                CatalogOverview::class,
                SiteVisitsChartWidget::class,
                SiteTrafficBreakdownWidget::class,
                DashboardHighlights::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
