<?php

namespace App\Http\Controllers\Kds;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Table;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class KdsController extends Controller
{
    /**
     * Menampilkan papan Kitchen Display System (KDS) Dark Mode Back-of-House.
     */
    public function index(): View
    {
        $initialPayload = $this->buildActiveOrdersPayload();

        return view('kds.board', compact('initialPayload'));
    }

    /**
     * Endpoint polling JSON otomatis tiap 10 detik untuk KDS.
     */
    public function activeOrders(): JsonResponse
    {
        return response()->json($this->buildActiveOrdersPayload());
    }

    /**
     * Memproses transisi status pesanan atau konfirmasi pembayaran kasir (1-Klik).
     */
    public function updateStatus(Request $request, Order $order): JsonResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'in:confirm_cash,cooking,ready,completed,cancelled'],
        ]);

        $action = $validated['action'];

        DB::transaction(function () use ($order, $action) {
            if ($action === 'confirm_cash') {
                $order->update([
                    'payment_status' => 'paid',
                    'paid_at' => $order->paid_at ?? now(),
                    'order_status' => $order->order_status === 'pending' ? 'received' : $order->order_status,
                ]);
            } elseif ($action === 'cooking') {
                $order->update(['order_status' => 'cooking']);
            } elseif ($action === 'ready') {
                $order->update(['order_status' => 'ready']);
            } elseif (in_array($action, ['completed', 'cancelled'], true)) {
                $wasCancelled = $order->order_status === 'cancelled';
                $order->update(['order_status' => $action]);

                if ($action === 'cancelled' && ! $wasCancelled) {
                    $order->loadMissing('items.menu');
                    foreach ($order->items as $orderItem) {
                        $orderItem->menu?->restoreStock((int) $orderItem->quantity);
                    }
                }

                // Bebaskan meja jika tidak ada pesanan aktif lain di meja tersebut
                if ($order->table_id) {
                    $hasOtherActive = Order::where('table_id', $order->table_id)
                        ->where('id', '!=', $order->id)
                        ->whereIn('order_status', ['pending', 'received', 'cooking', 'ready'])
                        ->exists();

                    if (! $hasOtherActive) {
                        Table::where('id', $order->table_id)->update(['status' => 'available']);
                    }
                }
            }
        });

        $order->refresh();

        return response()->json([
            'success' => true,
            'order_status' => $order->order_status,
            'payment_status' => $order->payment_status,
        ]);
    }

    /**
     * Membuat pesanan manual dari kasir (Dine-in atau Takeaway/Bungkus).
     */
    public function storeManualOrder(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'order_type' => ['required', 'in:dine_in,takeaway'],
            'table_id' => ['nullable', 'integer', 'exists:tables,id'],
            'customer_name' => ['required', 'string', 'max:100'],
            'payment_status' => ['required', 'in:paid,unpaid'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_id' => ['required', 'integer', 'exists:menus,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:50'],
            'items.*.kitchen_notes' => ['nullable', 'string', 'max:100'],
        ]);

        if ($validated['order_type'] === 'dine_in' && empty($validated['table_id'])) {
            return response()->json(['message' => 'Silakan pilih meja untuk layanan Dine-in.'], 422);
        }

        DB::beginTransaction();

        try {
            $subtotal = 0;
            $prepared = [];

            foreach ($validated['items'] as $line) {
                $menu = Menu::findOrFail($line['menu_id']);
                $lineSubtotal = (int) $menu->base_price * (int) $line['quantity'];
                $subtotal += $lineSubtotal;

                $prepared[] = [
                    'menu' => $menu,
                    'quantity' => (int) $line['quantity'],
                    'subtotal' => $lineSubtotal,
                    'kitchen_notes' => isset($line['kitchen_notes']) ? trim((string) $line['kitchen_notes']) : null,
                ];
            }

            $taxAmount = (int) round($subtotal * 0.10);
            $totalAmount = $subtotal + $taxAmount;

            $nextOrderSeq = (int) (Order::max('id') ?? 0) + 1;
            $takeawayNumber = null;
            if ($validated['order_type'] === 'takeaway') {
                $takeawayCountToday = Order::where('order_type', 'takeaway')->whereDate('created_at', today())->count() + 1;
                $takeawayNumber = 'T-' . str_pad((string) $takeawayCountToday, 2, '0', STR_PAD_LEFT);
            }

            $isPaid = $validated['payment_status'] === 'paid';

            $order = Order::create([
                'order_number' => 'ORD-' . str_pad((string) $nextOrderSeq, 4, '0', STR_PAD_LEFT),
                'order_type' => $validated['order_type'],
                'table_id' => $validated['order_type'] === 'dine_in' ? $validated['table_id'] : null,
                'takeaway_number' => $takeawayNumber,
                'customer_name' => trim($validated['customer_name']),
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'payment_method' => 'cash',
                'payment_status' => $validated['payment_status'],
                'order_status' => $isPaid ? 'received' : 'pending',
                'paid_at' => $isPaid ? now() : null,
            ]);

            foreach ($prepared as $item) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'menu_id' => $item['menu']->id,
                    'quantity' => $item['quantity'],
                    'base_price' => (int) $item['menu']->base_price,
                    'subtotal' => $item['subtotal'],
                    'kitchen_notes' => $item['kitchen_notes'] ?: null,
                ]);
            }

            if ($order->table_id) {
                Table::where('id', $order->table_id)->update(['status' => 'occupied']);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'order_number' => $order->order_number,
            ], 201);
        } catch (Throwable $e) {
            DB::rollBack();

            return response()->json(['message' => 'Gagal menyimpan pesanan manual.'], 500);
        }
    }

    /**
     * Halaman cetak tiket kerja dapur format termal.
     */
    public function printTicket(Order $order): View
    {
        $order->load(['table', 'items.menu', 'items.modifiers']);

        return view('kds.ticket-print', compact('order'));
    }

    private function buildActiveOrdersPayload(): array
    {
        $orders = Order::with(['table', 'items.menu', 'items.modifiers'])
            ->whereIn('order_status', ['received', 'cooking', 'ready'])
            ->whereDate('created_at', today())
            ->orderBy('created_at', 'asc')
            ->get();

        $completedToday = Order::where('order_status', 'completed')
            ->whereDate('created_at', today())
            ->get(['created_at', 'updated_at']);

        $avgMinutes = 0;
        $avgSeconds = 0;
        if ($completedToday->isNotEmpty()) {
            $totalSecs = $completedToday->sum(fn ($o) => max(1, $o->created_at->diffInSeconds($o->updated_at)));
            $meanSecs = (int) round($totalSecs / $completedToday->count());
            $avgMinutes = intdiv($meanSecs, 60);
            $avgSeconds = $meanSecs % 60;
        }

        $mapped = $orders->map(function (Order $order) {
            $elapsedMinutes = (int) $order->created_at->diffInMinutes(now());
            $slaLevel = $elapsedMinutes >= 10 ? 'urgent' : ($elapsedMinutes >= 5 ? 'warn' : 'normal');

            return [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'order_type' => $order->order_type,
                'service_label' => strtoupper($order->service_label),
                'table_number' => $order->table?->table_number,
                'floor' => $order->table?->floor ?? 'Takeaway',
                'takeaway_number' => $order->takeaway_number,
                'customer_name' => $order->customer_name,
                'payment_status' => $order->payment_status,
                'order_status' => $order->order_status,
                'time_label' => $order->created_at->format('H:i') . ' WIB',
                'elapsed_minutes' => $elapsedMinutes,
                'sla_level' => $slaLevel,
                'print_url' => route('kds.orders.print', $order),
                'items' => $order->items->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'menu_name' => $item->menu?->name ?? 'Menu',
                        'quantity' => (int) $item->quantity,
                        'kitchen_notes' => $item->kitchen_notes,
                        'modifiers' => $item->modifiers->pluck('modifier_name')->values()->all(),
                    ];
                })->values()->all(),
            ];
        })->values()->all();

        // All-Day Count: total porsi hidangan yang sudah dikonfirmasi & sedang antre / dimasak
        $allDayMap = [];
        foreach ($orders->whereIn('order_status', ['received', 'cooking']) as $ord) {
            foreach ($ord->items as $item) {
                $name = $item->menu?->name ?? 'Menu';
                if (! isset($allDayMap[$name])) {
                    $allDayMap[$name] = 0;
                }
                $allDayMap[$name] += (int) $item->quantity;
            }
        }
        arsort($allDayMap);
        $allDayItems = collect($allDayMap)->map(fn ($qty, $name) => [
            'name' => $name,
            'qty' => $qty,
        ])->values()->all();

        $waiting = collect($mapped)->where('order_status', 'received')->count();
        $cooking = collect($mapped)->where('order_status', 'cooking')->count();
        $ready = collect($mapped)->where('order_status', 'ready')->count();

        return [
            'orders' => $mapped,
            'all_day_items' => $allDayItems,
            'stats' => [
                'total' => count($mapped),
                'waiting' => $waiting,
                'cooking' => $cooking,
                'ready' => $ready,
                'avg_time' => $completedToday->isNotEmpty() ? "{$avgMinutes}m {$avgSeconds}s" : '0m 0s',
                'completed_today' => $completedToday->count(),
            ],
        ];
    }
}
