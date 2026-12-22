<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class SalesChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected int | string | array $columnSpan = 'full';

    protected ?string $pollingInterval = '60s';

    public ?string $filter = '30';

    public static function canView(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can('view_dashboard');
    }

    public function getHeading(): ?string
    {
        return 'Sales Revenue Trend';
    }

    public function getDescription(): ?string
    {
        return match ($this->filter) {
            '7'  => 'Daily confirmed revenue (paid, processing, shipped, completed) over the last 7 days.',
            '90' => 'Daily confirmed revenue over the last 90 days.',
            default => 'Daily confirmed revenue over the last 30 days.',
        };
    }

    protected function getFilters(): ?array
    {
        return [
            '7'  => 'Last 7 Days',
            '30' => 'Last 30 Days',
            '90' => 'Last 90 Days',
        ];
    }

    protected function getData(): array
    {
        $days = (int) ($this->filter ?? 30);
        $startDate = Carbon::today()->subDays($days - 1);

        $salesByDate = Order::query()
            ->whereIn('status', ['paid', 'processing', 'shipped', 'completed'])
            ->where('created_at', '>=', $startDate)
            ->selectRaw('DATE(created_at) as sale_date, SUM(total_amount) as daily_total')
            ->groupBy('sale_date')
            ->pluck('daily_total', 'sale_date');

        $labels = [];
        $values = [];

        for ($i = $days - 1; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $dateKey = $date->toDateString();

            $labels[] = $date->format('M d');
            $values[] = round((float) ($salesByDate[$dateKey] ?? 0), 2);
        }

        return [
            'datasets' => [
                [
                    'label'           => 'Revenue ($)',
                    'data'            => $values,
                    'fill'            => true,
                    'tension'         => 0.35,
                    'borderColor'     => '#4f46e5',
                    'backgroundColor' => 'rgba(79, 70, 229, 0.15)',
                    'pointRadius'     => 3,
                    'pointHoverRadius' => 5,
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
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                ],
            ],
        ];
    }
}
