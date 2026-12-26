<?php

namespace App\Filament\Widgets;

use App\Models\SiteVisit;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class SiteVisitsChartWidget extends ChartWidget
{
    protected ?string $heading = 'Evolución de visitas';

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '280px';

    protected static ?int $sort = 3;

    public ?string $filter = '60';

    protected function getFilters(): ?array
    {
        return [
            '30' => 'Últimos 30 días',
            '60' => 'Últimos 60 días',
            '90' => 'Últimos 90 días',
            'all' => 'Todo el tiempo',
        ];
    }

    public function getHeading(): ?string
    {
        return match ($this->filter) {
            '30' => 'Evolución de visitas · últimos 30 días',
            '90' => 'Evolución de visitas · últimos 90 días',
            'all' => 'Evolución de visitas · todo el tiempo',
            default => 'Evolución de visitas · últimos 60 días',
        };
    }

    protected function getData(): array
    {
        $days = $this->filter === 'all' ? null : max(7, (int) ($this->filter ?: 60));

        $query = SiteVisit::query()
            ->selectRaw('visited_date, COUNT(*) as total')
            ->groupBy('visited_date')
            ->orderBy('visited_date');

        if ($days !== null) {
            $startDate = now()->subDays($days - 1)->toDateString();
            $query->where('visited_date', '>=', $startDate);
        } else {
            $firstDate = SiteVisit::query()->min('visited_date');
            $startDate = $firstDate ? Carbon::parse($firstDate)->toDateString() : now()->subDays(29)->toDateString();
        }

        $countsByDate = $query->pluck('total', 'visited_date')
            ->mapWithKeys(fn ($total, $date): array => [Carbon::parse($date)->toDateString() => (int) $total]);

        $labels = [];
        $values = [];
        $cursor = Carbon::parse($startDate);
        $end = now()->startOfDay();

        while ($cursor->lte($end)) {
            $key = $cursor->toDateString();
            $labels[] = $cursor->format('d/m');
            $values[] = $countsByDate->get($key, 0);
            $cursor->addDay();
        }

        return [
            'datasets' => [
                [
                    'label' => 'Visitas',
                    'data' => $values,
                    'borderColor' => '#f97316',
                    'backgroundColor' => 'rgba(249, 115, 22, 0.14)',
                    'borderWidth' => 2.5,
                    'fill' => true,
                    'tension' => 0.4,
                    'pointRadius' => 0,
                    'pointHoverRadius' => 5,
                    'pointHoverBackgroundColor' => '#f97316',
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => [
                    'display' => false,
                ],
            ],
            'interaction' => [
                'mode' => 'index',
                'intersect' => false,
            ],
            'scales' => [
                'x' => [
                    'grid' => [
                        'display' => false,
                    ],
                    'ticks' => [
                        'maxTicksLimit' => 9,
                    ],
                ],
                'y' => [
                    'beginAtZero' => true,
                    'ticks' => [
                        'precision' => 0,
                    ],
                ],
            ],
        ];
    }
}
