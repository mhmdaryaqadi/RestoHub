<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OrderResource\Pages;
use App\Models\Order;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static ?string $navigationIcon = 'heroicon-o-receipt-percent';

    protected static ?string $navigationLabel = 'Riwayat Transaksi';

    protected static ?string $navigationGroup = 'Operasional';

    protected static ?int $navigationSort = 2;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('order_number')
                    ->label('No. Nota')
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                Tables\Columns\TextColumn::make('order_type')
                    ->label('Layanan')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'dine_in' ? 'Dine-In' : 'Takeaway')
                    ->color(fn (string $state): string => $state === 'dine_in' ? 'info' : 'gray'),
                Tables\Columns\TextColumn::make('table.table_number')
                    ->label('Meja / Bungkus')
                    ->formatStateUsing(fn ($state, Order $record): string => $record->order_type === 'dine_in'
                        ? ('Meja ' . ($state ?? '-'))
                        : ($record->takeaway_number ?? 'Takeaway')),
                Tables\Columns\TextColumn::make('customer_name')
                    ->label('Pemesan')
                    ->searchable(),
                Tables\Columns\TextColumn::make('total_amount')
                    ->label('Total (Nett)')
                    ->money('IDR', locale: 'id')
                    ->sortable(),
                Tables\Columns\TextColumn::make('payment_method')
                    ->label('Metode')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => strtoupper($state)),
                Tables\Columns\TextColumn::make('payment_status')
                    ->label('Pembayaran')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'paid' => 'success',
                        'unpaid' => 'warning',
                        default => 'danger',
                    }),
                Tables\Columns\TextColumn::make('order_status')
                    ->label('Status Dapur')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'completed' => 'success',
                        'ready' => 'info',
                        'cooking' => 'warning',
                        'received' => 'primary',
                        'cancelled' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Waktu Masuk')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('payment_status')
                    ->label('Status Bayar')
                    ->options([
                        'unpaid' => 'Unpaid',
                        'paid' => 'Paid',
                        'expired' => 'Expired',
                        'failed' => 'Failed',
                    ]),
                Tables\Filters\SelectFilter::make('order_status')
                    ->label('Status Dapur')
                    ->options([
                        'pending' => 'Pending',
                        'received' => 'Pesanan Baru',
                        'cooking' => 'Sedang Dimasak',
                        'ready' => 'Siap Disajikan',
                        'completed' => 'Selesai',
                        'cancelled' => 'Dibatalkan',
                    ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('Informasi Transaksi')
                    ->schema([
                        Infolists\Components\TextEntry::make('order_number')->label('Nomor Nota'),
                        Infolists\Components\TextEntry::make('customer_name')->label('Nama Pemesan'),
                        Infolists\Components\TextEntry::make('order_type')->label('Jenis Layanan'),
                        Infolists\Components\TextEntry::make('payment_method')->label('Metode Bayar'),
                        Infolists\Components\TextEntry::make('payment_status')->label('Status Bayar')->badge(),
                        Infolists\Components\TextEntry::make('order_status')->label('Status Dapur')->badge(),
                        Infolists\Components\TextEntry::make('subtotal')->label('Subtotal')->money('IDR', locale: 'id'),
                        Infolists\Components\TextEntry::make('tax_amount')->label('Pajak PB1 (10%)')->money('IDR', locale: 'id'),
                        Infolists\Components\TextEntry::make('total_amount')->label('Total Akhir')->money('IDR', locale: 'id')->weight('bold'),
                        Infolists\Components\TextEntry::make('midtrans_transaction_id')->label('Midtrans TX ID')->placeholder('-'),
                        Infolists\Components\TextEntry::make('payment_type_detail')->label('Kanal Pembayaran')->placeholder('-'),
                        Infolists\Components\TextEntry::make('paid_at')->label('Waktu Lunas')->dateTime('d M Y H:i')->placeholder('-'),
                    ])->columns(3),
                Infolists\Components\Section::make('Daftar Item Pesanan')
                    ->schema([
                        Infolists\Components\RepeatableEntry::make('items')
                            ->label('')
                            ->schema([
                                Infolists\Components\TextEntry::make('menu.name')->label('Menu'),
                                Infolists\Components\TextEntry::make('quantity')->label('Qty'),
                                Infolists\Components\TextEntry::make('subtotal')->label('Subtotal')->money('IDR', locale: 'id'),
                                Infolists\Components\TextEntry::make('kitchen_notes')->label('Catatan Koki')->placeholder('-'),
                            ])->columns(4),
                    ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrders::route('/'),
            'view' => Pages\ViewOrder::route('/{record}'),
        ];
    }
}
