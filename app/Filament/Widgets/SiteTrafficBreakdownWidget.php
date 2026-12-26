<?php

namespace App\Filament\Widgets;

use App\Models\SiteVisit;
use Filament\Widgets\Widget;

class SiteTrafficBreakdownWidget extends Widget
{
    protected string $view = 'filament.widgets.site-traffic-breakdown';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 4;

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $since = now()->subDays(29)->toDateString();

        $visitsToday = SiteVisit::query()->where('visited_date', now()->toDateString())->count();
        $uniqueToday = SiteVisit::query()
            ->where('visited_date', now()->toDateString())
            ->distinct('visitor_hash')
            ->count('visitor_hash');
        $visits30d = SiteVisit::query()->where('visited_date', '>=', $since)->count();
        $totalAllTime = SiteVisit::query()->count();

        $countries = $this->percentageRows(
            SiteVisit::query()
                ->where('visited_date', '>=', $since)
                ->selectRaw('COALESCE(country_code, "") as item_key, COUNT(*) as total')
                ->groupBy('item_key')
                ->orderByDesc('total')
                ->limit(6)
                ->get()
                ->map(fn ($row): array => [
                    'label' => SiteVisit::countryName($row->item_key ?: null),
                    'total' => (int) $row->total,
                ])
                ->all(),
            $visits30d
        );

        $devices = $this->percentageRows(
            SiteVisit::query()
                ->where('visited_date', '>=', $since)
                ->selectRaw('device_type as item_key, COUNT(*) as total')
                ->groupBy('item_key')
                ->orderByDesc('total')
                ->get()
                ->map(fn ($row): array => [
                    'label' => SiteVisit::deviceLabel((string) $row->item_key),
                    'total' => (int) $row->total,
                ])
                ->all(),
            $visits30d
        );

        $sources = $this->percentageRows(
            SiteVisit::query()
                ->where('visited_date', '>=', $since)
                ->selectRaw('COALESCE(source, "Directo") as item_key, COUNT(*) as total')
                ->groupBy('item_key')
                ->orderByDesc('total')
                ->limit(6)
                ->get()
                ->map(fn ($row): array => [
                    'label' => (string) $row->item_key,
                    'total' => (int) $row->total,
                ])
                ->all(),
            $visits30d
        );

        return [
            'visitsToday' => $visitsToday,
            'uniqueToday' => $uniqueToday,
            'visits30d' => $visits30d,
            'totalAllTime' => $totalAllTime,
            'countries' => $countries,
            'devices' => $devices,
            'sources' => $sources,
        ];
    }

    /**
     * @param  array<int, array{label: string, total: int}>  $rows
     * @return array<int, array{label: string, total: int, percent: int}>
     */
    protected function percentageRows(array $rows, int $denominator): array
    {
        if ($denominator <= 0) {
            return [];
        }

        return array_map(fn (array $row): array => [
            'label' => $row['label'],
            'total' => $row['total'],
            'percent' => max(1, (int) round(($row['total'] / $denominator) * 100)),
        ], $rows);
    }
}
