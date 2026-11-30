<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use App\Models\Table;
use Filament\Widgets\Widget;

class OperationalPulseWidget extends Widget
{
    protected static string $view = 'filament.widgets.operational-pulse-widget';

    protected static ?int $sort = 0;

    protected static bool $isLazy = false;

    protected int | string | array $columnSpan = 'full';

    protected function getViewData(): array
    {
        $activeTableCount = Order::whereNotNull('table_id')
            ->whereIn('order_status', ['pending', 'received', 'cooking', 'ready'])
            ->distinct('table_id')
            ->count('table_id');
        $totalTables = Table::count();
        $unpaidBills = Order::where('payment_status', 'unpaid')
            ->where('order_status', '!=', 'cancelled')
            ->whereDate('created_at', today())
            ->count();
        $activeKitchen = Order::whereIn('order_status', ['received', 'cooking', 'ready'])
            ->whereDate('created_at', today())
            ->count();

        $hour = now()->hour;
        $greeting = match (true) {
            $hour < 11 => 'Selamat Pagi',
            $hour < 15 => 'Selamat Siang',
            $hour < 19 => 'Selamat Sore',
            default => 'Selamat Malam',
        };

        return [
            'userName' => auth()->user()?->name ?? 'Admin RestoHub',
            'greeting' => $greeting,
            'todayLabel' => now()->locale('id')->translatedFormat('l, d F Y'),
            'occupiedTables' => $activeTableCount,
            'totalTables' => $totalTables,
            'unpaidBills' => $unpaidBills,
            'activeKitchen' => $activeKitchen,
        ];
    }
}
