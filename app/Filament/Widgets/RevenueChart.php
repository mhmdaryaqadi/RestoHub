<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class RevenueChart extends ChartWidget
{
    protected static ?string $heading = 'Grafik Omzet Lunas (7 Hari Terakhir)';

    protected static ?int $sort = 2;

    protected static bool $isLazy = false;

    protected int | string | array $columnSpan = [
        'default' => 'full',
        'md' => 7,
    ];

    protected static ?string $maxHeight = '300px';

    protected function getData(): array
    {
        $labels = [];
        $totals = [];

        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $labels[] = $date->translatedFormat('d M');
            $totals[] = (int) Order::whereDate('created_at', $date)
                ->where('payment_status', 'paid')
                ->sum('total_amount');
        }

        return [
            'datasets' => [
                [
                    'label' => 'Pendapatan (Rp)',
                    'data' => $totals,
                    'borderColor' => '#EA580C',
                    'backgroundColor' => 'rgba(234, 88, 12, 0.14)',
                    'pointBackgroundColor' => '#EA580C',
                    'pointRadius' => 4,
                    'pointHoverRadius' => 6,
                    'borderWidth' => 2.5,
                    'fill' => true,
                    'tension' => 0.35,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getOptions(): RawJs
    {
        return RawJs::make(<<<'JS'
        {
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    min: 0,
                    suggestedMax: 200000,
                    grid: {
                        color: 'rgba(120, 113, 108, 0.10)'
                    },
                    ticks: {
                        precision: 0,
                        callback: (value) => {
                            if (value >= 1000000) return 'Rp ' + (value / 1000000).toFixed(1) + 'jt';
                            if (value >= 1000) return 'Rp ' + Math.round(value / 1000) + 'rb';
                            return 'Rp ' + value;
                        }
                    }
                },
                x: {
                    grid: { display: false }
                }
            }
        }
        JS);
    }

    protected function getType(): string
    {
        return 'line';
    }
}
