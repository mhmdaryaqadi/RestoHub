<?php

namespace App\Filament\Widgets;

use App\Models\Menu;
use App\Models\Order;
use App\Models\Table;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends BaseWidget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected int | string | array $columnSpan = 'full';

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        $todayOrders = Order::whereDate('created_at', today())
            ->where('order_status', '!=', 'cancelled')
            ->count();
        $todayRevenue = Order::whereDate('created_at', today())
            ->where('payment_status', 'paid')
            ->sum('total_amount');
        $activeKitchen = Order::whereIn('order_status', ['received', 'cooking', 'ready'])
            ->whereDate('created_at', today())
            ->count();
        $occupiedTables = Table::where('status', 'occupied')->count();
        $totalTables = Table::count();
        $availableMenus = Menu::where('is_available', true)->count();

        return [
            Stat::make('Omzet Lunas Hari Ini', 'Rp ' . number_format((int) $todayRevenue, 0, ',', '.'))
                ->description('Termasuk pajak PB1 10%')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success'),
            Stat::make('Pesanan Hari Ini', (string) $todayOrders)
                ->description('Antrean aktif di dapur: ' . $activeKitchen)
                ->descriptionIcon('heroicon-m-shopping-bag')
                ->color('primary'),
            Stat::make('Okupansi Meja', $occupiedTables . ' / ' . $totalTables)
                ->description(($totalTables - $occupiedTables) . ' meja tersedia')
                ->descriptionIcon('heroicon-m-table-cells')
                ->color($occupiedTables > 0 ? 'warning' : 'gray'),
            Stat::make('Menu Tersedia', $availableMenus . ' / ' . Menu::count())
                ->description('Sinkron ke katalog QR')
                ->descriptionIcon('heroicon-m-squares-2x2')
                ->color('info'),
        ];
    }
}
