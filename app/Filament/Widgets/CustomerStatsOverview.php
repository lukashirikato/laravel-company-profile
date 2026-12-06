<?php

namespace App\Filament\Widgets;

use App\Models\Customer;
use App\Models\Order;
use Illuminate\Support\Facades\Cache;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Card;

class CustomerStatsOverview extends StatsOverviewWidget
{
    protected function getCards(): array
    {
        $metrics = Cache::remember('filament.dashboard.customer_stats', 120, function () {
            return [
                'customers' => Customer::count(),
                'orders' => Order::count(),
                'revenue' => (int) Order::where('status', 'paid')->sum('amount')
                    - (int) Order::where('status', 'paid')->sum('discount'),
            ];
        });

        return [
            Card::make('Total Customers', $metrics['customers'])
                ->description('All registered members')
                ->descriptionIcon('heroicon-m-user-group')
                ->color('success'),
            Card::make('Total Orders', $metrics['orders'])
                ->description('All time orders')
                ->descriptionIcon('heroicon-m-shopping-bag')
                ->color('primary'),
            Card::make('Total Revenue', 'Rp ' . number_format($metrics['revenue'], 0, ',', '.'))
                ->description('Paid transactions')
                ->descriptionIcon('heroicon-m-currency-dollar')
                ->color('success'),
        ];
    }
}
