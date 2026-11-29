<?php

namespace App\Filament\Widgets;

use App\Models\OrderItem;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Support\Facades\DB;

class TopMenusWidget extends BaseWidget
{
    protected static ?string $heading = 'Menu Terlaris';

    protected static ?int $sort = 3;

    protected int | string | array $columnSpan = 'full';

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
                Tables\Columns\TextColumn::make('menu_name')->label('Nama Hidangan'),
                Tables\Columns\TextColumn::make('category_name')->label('Kategori')->badge(),
                Tables\Columns\TextColumn::make('total_qty')->label('Terjual')->suffix(' porsi')->alignCenter(),
                Tables\Columns\TextColumn::make('total_revenue')->label('Total Penjualan')->money('IDR', locale: 'id'),
            ])
            ->paginated(false);
    }

    public function getTableRecordKey($record): string
    {
        return (string) $record->id;
    }
}
