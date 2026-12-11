<?php

namespace App\Filament\Resources\OrderResource\Pages;

use App\Filament\Resources\OrderResource;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Pages\ListRecords;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('export_excel')
                ->label('Ekspor Excel (.xlsx)')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->form([
                    Forms\Components\DatePicker::make('start_date')
                        ->label('Dari Tanggal')
                        ->default(now()->startOfMonth())
                        ->required(),
                    Forms\Components\DatePicker::make('end_date')
                        ->label('Sampai Tanggal')
                        ->default(now())
                        ->required(),
                    Forms\Components\Select::make('payment_status')
                        ->label('Filter Pembayaran')
                        ->options([
                            'all' => 'Semua Status',
                            'paid' => 'Lunas (Paid) Saja',
                            'unpaid' => 'Belum Bayar (Unpaid) Saja',
                        ])
                        ->default('all')
                        ->required(),
                ])
                ->action(function (array $data) {
                    $url = route('admin.reports.export', [
                        'start_date' => $data['start_date'],
                        'end_date' => $data['end_date'],
                        'payment_status' => $data['payment_status'],
                    ]);

                    $this->js('window.location.assign(' . json_encode($url) . ')');
                }),
        ];
    }
}
