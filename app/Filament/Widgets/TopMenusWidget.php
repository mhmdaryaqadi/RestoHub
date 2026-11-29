<?php

namespace App\Filament\Widgets;

use App\Models\OrderItem;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Support\Facades\DB;

class TopMenusWidget extends BaseWidget
{
    protected static ?string $heading = 'Top 5 Menu Terlaris';

    protected static ?int $sort = 3;

    protected static bool $isLazy = false;

    protected int | string | array $columnSpan = [
        'default' => 'full',
        'md' => 5,
    ];

    public function table(Table $table): Table
    {
        return $table
            ->query(
                OrderItem::query()
                    ->select(
                        'menus.id',
                        'menus.name as menu_name',
                        'categories.name as category_name',
                        DB::raw('SUM(order_items.quantity) as total_qty'),
                        DB::raw('SUM(order_items.subtotal) as total_revenue')
                    )
                    ->join('menus', 'order_items.menu_id', '=', 'menus.id')
                    ->join('categories', 'menus.category_id', '=', 'categories.id')
                    ->join('orders', 'order_items.order_id', '=', 'orders.id')
                    ->where('orders.order_status', '!=', 'cancelled')
                    ->groupBy('menus.id', 'menus.name', 'categories.name')
                    ->orderByDesc('total_qty')
                    ->limit(5)
            )
            ->columns([
                Tables\Columns\TextColumn::make('menu_name')
                    ->label('Hidangan')
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('total_qty')
                    ->label('Terjual')
                    ->suffix(' porsi')
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('total_revenue')
                    ->label('Penjualan')
                    ->money('IDR', locale: 'id')
                    ->alignEnd(),
            ])
            ->emptyStateHeading('Belum ada penjualan')
            ->emptyStateDescription('Hidangan paling laris akan tampil di sini.')
            ->paginated(false);
    }

    public function getTableRecordKey($record): string
    {
        return (string) $record->id;
    }
}
