<?php

namespace App\Filament\Widgets;

use App\Models\Menu;
use App\Models\Order;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends BaseWidget
{
    protected function getStats(): array
    {
        $todayOrders = Order::whereDate('created_at', today())->count();
        $todayRevenue = Order::whereDate('created_at', today())
            ->where('payment_status', 'paid')
            ->sum('total_amount');
        $activeKitchen = Order::whereIn('order_status', ['received', 'cooking', 'ready'])->count();
        $availableMenus = Menu::where('is_available', true)->count();

        return [
            Stat::make('Omzet Lunas Hari Ini', 'Rp ' . number_format((int) $todayRevenue, 0, ',', '.'))
                ->description('Termasuk pajak PB1 10%')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success'),
            Stat::make('Total Pesanan Hari Ini', (string) $todayOrders)
                ->description('Antrean aktif di dapur: ' . $activeKitchen)
                ->descriptionIcon('heroicon-m-shopping-bag')
                ->color('primary'),
            Stat::make('Menu Tersedia', $availableMenus . ' / ' . Menu::count())
                ->description('Sinkron langsung ke katalog pelanggan')
                ->descriptionIcon('heroicon-m-squares-2x2')
                ->color('info'),
        ];
    }
}
