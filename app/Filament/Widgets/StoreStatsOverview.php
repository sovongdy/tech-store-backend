<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Products\ProductResource;
use App\Models\Order;
use App\Models\ProductVariant;
use Carbon\Carbon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StoreStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '30s';

    protected function getStats(): array
    {
        $confirmedStatuses = ['paid', 'processing', 'shipped', 'completed'];

        // 1. Total Revenue & 30-Day Revenue
        $totalRevenue = (float) Order::whereIn('status', $confirmedStatuses)
            ->sum('total_amount');

        $last30DaysRevenue = (float) Order::whereIn('status', $confirmedStatuses)
            ->where('created_at', '>=', Carbon::now()->subDays(30))
            ->sum('total_amount');

        // 7-day sparkline trend for the Total Revenue card
        $dailyTotals = Order::whereIn('status', $confirmedStatuses)
            ->where('created_at', '>=', Carbon::today()->subDays(6))
            ->selectRaw('DATE(created_at) as sale_date, SUM(total_amount) as total')
            ->groupBy('sale_date')
            ->pluck('total', 'sale_date');

        $revenueSparkline = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i)->toDateString();
            $revenueSparkline[] = round((float) ($dailyTotals[$date] ?? 0), 2);
        }

        // 2. Pending & Processing Orders
        $pendingOrders = Order::where('status', 'pending')->count();
        $paidReadyToPack = Order::where('status', 'paid')->count();

        // 3. Low-Stock & Out-of-Stock Variants (threshold: 5 units or fewer)
        $lowStockCount = ProductVariant::where('is_active', true)
            ->where('stock_quantity', '<=', 5)
            ->count();

        $outOfStockCount = ProductVariant::where('is_active', true)
            ->where('stock_quantity', '<=', 0)
            ->count();

        return [
            Stat::make('Total Revenue', '$' . number_format($totalRevenue, 2))
                ->description('$' . number_format($last30DaysRevenue, 2) . ' in the last 30 days')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->chart($revenueSparkline)
                ->color('success')
                ->url(OrderResource::getUrl('index')),

            Stat::make('Pending Orders', (string) $pendingOrders)
                ->description($paidReadyToPack > 0
                    ? "{$paidReadyToPack} paid order(s) ready to pack"
                    : 'Awaiting customer payment')
                ->descriptionIcon('heroicon-m-clock')
                ->color($pendingOrders > 0 ? 'warning' : 'success')
                ->url(OrderResource::getUrl('index')),

            Stat::make('Low-Stock Products', (string) $lowStockCount)
                ->description($outOfStockCount > 0
                    ? "{$outOfStockCount} variant(s) completely out of stock"
                    : 'Variants with 5 or fewer units left')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color($outOfStockCount > 0 ? 'danger' : ($lowStockCount > 0 ? 'warning' : 'success'))
                ->url(ProductResource::getUrl('index')),
        ];
    }
}