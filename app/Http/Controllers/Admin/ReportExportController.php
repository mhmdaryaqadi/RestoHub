<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportExportController extends Controller
{
    /**
     * Ekspor Rekap Operasional lengkap (3 Sheet: Ringkasan, Detail Transaksi, Rekap Menu & Stok) ke .xlsx.
     */
    public function export(Request $request): BinaryFileResponse
    {
        $startDate = $request->query('start_date')
            ? Carbon::parse((string) $request->query('start_date'))->startOfDay()
            : now()->startOfMonth()->startOfDay();

        $endDate = $request->query('end_date')
            ? Carbon::parse((string) $request->query('end_date'))->endOfDay()
            : now()->endOfDay();

        $paymentFilter = $request->query('payment_status', 'all');

        $orders = Order::with(['table', 'items.menu', 'items.modifiers'])
            ->whereBetween('created_at', [$startDate, $endDate])
            ->when(in_array($paymentFilter, ['paid', 'unpaid', 'expired', 'failed'], true), fn ($q) => $q->where('payment_status', $paymentFilter))
            ->orderBy('created_at', 'desc')
            ->get();

        $tempDir = storage_path('app/temp');
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        $fileName = sprintf(
            'Rekap_Operasional_RestoHub_%s_sd_%s.xlsx',
            $startDate->format('Ymd'),
            $endDate->format('Ymd')
        );
        $filePath = $tempDir . DIRECTORY_SEPARATOR . $fileName;

        $headerStyle = (new Style())
            ->setFontBold()
            ->setFontSize(11)
            ->setFontColor(Color::WHITE)
            ->setBackgroundColor('1C1917');

        $sectionStyle = (new Style())
            ->setFontBold()
            ->setFontSize(11)
            ->setFontColor('EA580C');

        $boldStyle = (new Style())->setFontBold();

        $writer = new Writer();
        $writer->openToFile($filePath);

        // === SHEET 1: RINGKASAN OPERASIONAL ===
        $sheetSummary = $writer->getCurrentSheet();
        $sheetSummary->setName('Ringkasan Operasional');

        $nonCancelled = $orders->where('order_status', '!=', 'cancelled');
        $paidOrders = $nonCancelled->where('payment_status', 'paid');
        $unpaidOrders = $nonCancelled->where('payment_status', 'unpaid');
        $cancelledOrders = $orders->where('order_status', 'cancelled');

        $paidCash = $paidOrders->where('payment_method', 'cash');
        $paidMidtrans = $paidOrders->where('payment_method', 'midtrans');

        $dineInTable = $nonCancelled->filter(fn (Order $o) => $o->order_type === 'dine_in' && $o->table_id !== null);
        $dineInMarker = $nonCancelled->filter(fn (Order $o) => $o->order_type === 'dine_in' && $o->table_id === null);
        $takeawayOrders = $nonCancelled->where('order_type', 'takeaway');

        $writer->addRow(Row::fromValues(['RESTOHUB — REKAP OPERASIONAL & KEUANGAN'], $sectionStyle));
        $writer->addRow(Row::fromValues(['Periode Laporan', $startDate->format('d/m/Y') . ' s/d ' . $endDate->format('d/m/Y')]));
        $writer->addRow(Row::fromValues(['Filter Pembayaran', strtoupper($paymentFilter)]));
        $writer->addRow(Row::fromValues(['Waktu Ekspor', now()->format('d/m/Y H:i:s') . ' WIB']));
        $writer->addRow(Row::fromValues([]));

        $writer->addRow(Row::fromValues(['Metrik Ringkasan', 'Jumlah / Nilai'], $headerStyle));
        $writer->addRow(Row::fromValues(['Total Pesanan Masuk (Semua Status)', $orders->count()]));
        $writer->addRow(Row::fromValues(['Pesanan Valid (Non-Batal)', $nonCancelled->count()]));
        $writer->addRow(Row::fromValues(['Pesanan Lunas', $paidOrders->count()]));
        $writer->addRow(Row::fromValues(['Pesanan Belum Bayar', $unpaidOrders->count()]));
        $writer->addRow(Row::fromValues(['Pesanan Dibatalkan', $cancelledOrders->count()]));
        $writer->addRow(Row::fromValues([]));

        $writer->addRow(Row::fromValues(['Ringkasan Keuangan (Pesanan Lunas)', 'Nominal (Rp)'], $headerStyle));
        $writer->addRow(Row::fromValues(['Subtotal Menu Lunas', (int) $paidOrders->sum('subtotal')]));
        $writer->addRow(Row::fromValues(['Pajak Restoran PB1 (10%)', (int) $paidOrders->sum('tax_amount')]));
        $writer->addRow(Row::fromValues(['Total Pendapatan Bersih (Nett Lunas)', (int) $paidOrders->sum('total_amount')], $boldStyle));
        $writer->addRow(Row::fromValues(['Total Tagihan Belum Terbayar', (int) $unpaidOrders->sum('total_amount')]));
        $writer->addRow(Row::fromValues([]));

        $writer->addRow(Row::fromValues(['Breakdown Metode Pembayaran (Lunas)', 'Jumlah Transaksi', 'Total Nominal (Rp)'], $headerStyle));
        $writer->addRow(Row::fromValues(['Tunai Kasir (Cash)', $paidCash->count(), (int) $paidCash->sum('total_amount')]));
        $writer->addRow(Row::fromValues(['Midtrans (QRIS / E-Wallet / VA)', $paidMidtrans->count(), (int) $paidMidtrans->sum('total_amount')]));
        $writer->addRow(Row::fromValues([]));

        $writer->addRow(Row::fromValues(['Breakdown Tipe Layanan (Non-Batal)', 'Jumlah Transaksi', 'Total Nominal (Rp)'], $headerStyle));
        $writer->addRow(Row::fromValues(['Dine-In Scan QR Meja', $dineInTable->count(), (int) $dineInTable->sum('total_amount')]));
        $writer->addRow(Row::fromValues(['Dine-In Penanda Kasir (Ala McD)', $dineInMarker->count(), (int) $dineInMarker->sum('total_amount')]));
        $writer->addRow(Row::fromValues(['Takeaway / Bawa Pulang', $takeawayOrders->count(), (int) $takeawayOrders->sum('total_amount')]));

        // === SHEET 2: DETAIL TRANSAKSI ===
        $sheetDetail = $writer->addNewSheetAndMakeItCurrent();
        $sheetDetail->setName('Detail Transaksi');

        $writer->addRow(Row::fromValues([
            'No',
            'No. Order',
            'Waktu Masuk (WIB)',
            'Tipe Layanan',
            'Meja / Penanda / Takeaway',
            'Nama Pelanggan',
            'Rincian Item, Varian & Catatan',
            'Subtotal (Rp)',
            'PB1 10% (Rp)',
            'Total Nett (Rp)',
            'Metode Bayar',
            'Status Bayar',
            'Status Dapur',
            'Waktu Lunas (WIB)',
        ], $headerStyle));

        foreach ($orders as $idx => $order) {
            $itemLines = $order->items->map(function ($item) {
                $name = ($item->menu?->name ?? 'Menu') . ' x' . $item->quantity;
                $mods = $item->modifiers->pluck('modifier_name')->join(', ');
                $note = $item->kitchen_notes ? (' [Catatan: ' . $item->kitchen_notes . ']') : '';

                return $name . ($mods ? " ({$mods})" : '') . $note;
            })->join(' | ');

            $writer->addRow(Row::fromValues([
                $idx + 1,
                $order->order_number,
                $order->created_at?->format('d/m/Y H:i') ?? '-',
                $order->order_type === 'dine_in' ? 'Dine-In' : 'Takeaway',
                $order->service_label,
                $order->customer_name,
                $itemLines ?: '-',
                (int) $order->subtotal,
                (int) $order->tax_amount,
                (int) $order->total_amount,
                $order->payment_method === 'midtrans' ? 'Midtrans' : 'Cash',
                strtoupper($order->payment_status),
                strtoupper($order->order_status),
                $order->paid_at ? $order->paid_at->format('d/m/Y H:i') : '-',
            ]));
        }

        // === SHEET 3: REKAP PENJUALAN & STOK MENU ===
        $sheetMenus = $writer->addNewSheetAndMakeItCurrent();
        $sheetMenus->setName('Rekap Menu & Stok');

        $writer->addRow(Row::fromValues([
            'No',
            'Nama Menu',
            'Kategori',
            'Harga Dasar (Rp)',
            'Sisa Stok Saat Ini',
            'Status Aktif',
            'Porsi Terjual (Periode)',
            'Total Penjualan Item (Rp)',
        ], $headerStyle));

        $salesByMenu = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->whereBetween('orders.created_at', [$startDate, $endDate])
            ->where('orders.order_status', '!=', 'cancelled')
            ->select(
                'order_items.menu_id',
                DB::raw('SUM(order_items.quantity) as sold_qty'),
                DB::raw('SUM(order_items.subtotal) as sold_subtotal')
            )
            ->groupBy('order_items.menu_id')
            ->get()
            ->keyBy('menu_id');

        $menus = Menu::with('category')->orderBy('category_id')->orderBy('name')->get();

        foreach ($menus as $idx => $menu) {
            $sale = $salesByMenu->get($menu->id);
            $writer->addRow(Row::fromValues([
                $idx + 1,
                $menu->name,
                $menu->category?->name ?? '-',
                (int) $menu->base_price,
                $menu->stock === null ? 'Unlimited' : (int) $menu->stock,
                $menu->is_available ? 'Tersedia' : 'Habis / Nonaktif',
                (int) ($sale->sold_qty ?? 0),
                (int) ($sale->sold_subtotal ?? 0),
            ]));
        }

        $writer->close();

        return response()->download($filePath, $fileName)->deleteFileAfterSend(true);
    }
}
