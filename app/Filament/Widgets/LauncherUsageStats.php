<?php

namespace App\Filament\Widgets;

use App\Models\LauncherInstallation;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class LauncherUsageStats extends StatsOverviewWidget
{
    protected ?string $heading = 'PelisMaratón Launcher';

    protected ?string $description = 'Instalaciones únicas, usuarios activos y versiones en uso.';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 99;

    protected function getStats(): array
    {
        $onlineNow = LauncherInstallation::query()
            ->where('last_seen_at', '>=', now()->subMinutes(10))
            ->count();

        $onlineSignedIn = LauncherInstallation::query()
            ->where('last_seen_at', '>=', now()->subMinutes(10))
            ->whereNotNull('user_id')
            ->count();

        $activeToday = LauncherInstallation::query()
            ->where('last_seen_at', '>=', now()->startOfDay())
            ->count();

        $activeWeek = LauncherInstallation::query()
            ->where('last_seen_at', '>=', now()->subDays(7))
            ->count();

        $totalInstalls = LauncherInstallation::query()->count();

        $versionsSummary = LauncherInstallation::query()
            ->selectRaw('COALESCE(app_version, "desconocida") as version, COUNT(*) as total')
            ->groupBy('version')
            ->orderByDesc('total')
            ->limit(3)
            ->get()
            ->map(fn ($row): string => "v{$row->version}: {$row->total}")
            ->implode(' · ');

        return [
            Stat::make('Launcher en línea ahora', number_format($onlineNow))
                ->description($onlineNow > 0 ? "{$onlineSignedIn} con cuenta · ".($onlineNow - $onlineSignedIn).' invitados' : 'Sin conexiones en los últimos 10 min')
                ->descriptionIcon('heroicon-m-signal')
                ->color($onlineNow > 0 ? 'success' : 'gray'),

            Stat::make('Activos hoy / 7 días', number_format($activeToday).' / '.number_format($activeWeek))
                ->description('PCs únicas activas en el launcher')
                ->descriptionIcon('heroicon-m-computer-desktop')
                ->color('info'),

            Stat::make('Instalaciones totales', number_format($totalInstalls))
                ->description($versionsSummary !== '' ? $versionsSummary : 'Esperando primeros reportes')
                ->descriptionIcon('heroicon-m-arrow-down-tray')
                ->color('primary'),
        ];
    }
}
