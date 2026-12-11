<?php

namespace App\Http\Controllers\Pos;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Menu;
use App\Models\ModifierOption;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemModifier;
use App\Models\Table;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class PosController extends Controller
{
    /**
     * Halaman utama Terminal Kasir (POS) Front-of-House.
     */
    public function index(): View
    {
        $categories = Category::orderBy('id')->get(['id', 'name', 'slug']);

        $menus = Menu::with(['category:id,name', 'modifierGroups.options'])
            ->orderBy('category_id')
            ->orderBy('name')
            ->get()
            ->map(function (Menu $menu) {
                return [
                    'id' => $menu->id,
                    'category_id' => $menu->category_id,
                    'category_name' => $menu->category?->name ?? 'Umum',
                    'name' => $menu->name,
                    'description' => $menu->description,
                    'base_price' => (int) $menu->base_price,
                    'stock' => $menu->stock,
                    'badge' => $menu->badge,
                    'is_available' => (bool) $menu->is_available,
                    'image_url' => $menu->image_url,
                    'modifier_groups' => $menu->modifierGroups->map(function ($group) {
                        return [
                            'id' => $group->id,
                            'name' => $group->name,
                            'is_required' => (bool) $group->is_required,
                            'max_selection' => (int) $group->max_selection,
                            'options' => $group->options->map(fn ($opt) => [
                                'id' => $opt->id,
                                'name' => $opt->name,
                                'extra_price' => (int) $opt->extra_price,
                                'is_available' => (bool) $opt->is_available,
                            ])->values()->all(),
                        ];
                    })->values()->all(),
                ];
            })
            ->values()
            ->all();

        $initialState = $this->buildPosState();

        return view('pos.terminal', compact('categories', 'menus', 'initialState'));
    }

    /**
     * Endpoint polling status meja, tagihan masuk, dan pesanan aktif untuk Kasir.
     */
    public function state(): JsonResponse
    {
        return response()->json($this->buildPosState());
    }

    /**
     * Input pesanan baru langsung oleh Kasir (Walk-in Dine-in / Takeaway) lengkap dengan varian & opsi Open Bill.
     */
    public function storeOrder(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'order_type' => ['required', 'in:dine_in,takeaway'],
            'table_id' => ['nullable', 'integer', 'exists:tables,id'],
            'marker_number' => ['nullable', 'string', 'max:20'],
            'customer_name' => ['required', 'string', 'max:100'],
            'payment_method' => ['required', 'in:cash,midtrans'],
            'payment_status' => ['required', 'in:paid,unpaid'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_id' => ['required', 'integer', 'exists:menus,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:50'],
            'items.*.option_ids' => ['nullable', 'array'],
            'items.*.option_ids.*' => ['integer', 'exists:modifier_options,id'],
            'items.*.kitchen_notes' => ['nullable', 'string', 'max:100'],
        ]);

        $markerClean = isset($validated['marker_number'])
            ? preg_replace('/^[Pp#\-\s]+/', '', trim((string) $validated['marker_number']))
            : '';

        if ($validated['order_type'] === 'dine_in' && empty($validated['table_id']) && $markerClean === '') {
            return response()->json([
                'message' => 'Pilih nomor meja atau masukkan nomor penanda meja (ala McD) untuk pesanan Dine-in.',
            ], 422);
        }

        DB::beginTransaction();

        try {
            $orderSubtotal = 0;
            $preparedItems = [];

            foreach ($validated['items'] as $line) {
                $menu = Menu::whereKey($line['menu_id'])->lockForUpdate()->firstOrFail();
                $quantity = (int) $line['quantity'];

                if (! $menu->hasSufficientStock($quantity)) {
                    DB::rollBack();
                    $msg = ($menu->stock !== null && $menu->stock > 0)
                        ? "Stok \"{$menu->name}\" tersisa {$menu->stock} porsi."
                        : "Menu \"{$menu->name}\" sedang tidak tersedia / habis.";

                    return response()->json(['message' => $msg], 422);
                }

                $optionIds = $line['option_ids'] ?? [];
                $options = empty($optionIds)
                    ? collect()
                    : ModifierOption::whereIn('id', $optionIds)->get();

                foreach ($options as $opt) {
                    if (! $opt->is_available) {
                        DB::rollBack();

                        return response()->json([
                            'message' => "Varian \"{$opt->name}\" sedang habis.",
                        ], 422);
                    }
                }

                $modifierExtraPerUnit = (int) $options->sum('extra_price');
                $unitPrice = (int) $menu->base_price + $modifierExtraPerUnit;
                $quantity = (int) $line['quantity'];
                $lineSubtotal = $unitPrice * $quantity;
                $orderSubtotal += $lineSubtotal;

                $preparedItems[] = [
                    'menu' => $menu,
                    'quantity' => $quantity,
                    'subtotal' => $lineSubtotal,
                    'kitchen_notes' => isset($line['kitchen_notes']) ? trim((string) $line['kitchen_notes']) : null,
                    'options' => $options,
                ];
            }

            $taxAmount = (int) round($orderSubtotal * 0.10);
            $totalAmount = $orderSubtotal + $taxAmount;
            $isPaid = $validated['payment_status'] === 'paid';

            $nextOrderSeq = (int) (Order::max('id') ?? 0) + 1;
            $takeawayNumber = null;
            if ($validated['order_type'] === 'takeaway') {
                $takeawayCountToday = Order::where('order_type', 'takeaway')
                    ->whereDate('created_at', today())
                    ->count() + 1;
                $takeawayNumber = 'T-' . str_pad((string) $takeawayCountToday, 2, '0', STR_PAD_LEFT);
            } elseif (empty($validated['table_id']) && $markerClean !== '') {
                $takeawayNumber = 'P-' . strtoupper($markerClean);
            }

            $order = Order::create([
                'order_number' => 'ORD-' . str_pad((string) $nextOrderSeq, 4, '0', STR_PAD_LEFT),
                'order_type' => $validated['order_type'],
                'table_id' => $validated['order_type'] === 'dine_in' ? $validated['table_id'] : null,
                'takeaway_number' => $takeawayNumber,
                'customer_name' => trim($validated['customer_name']),
                'subtotal' => $orderSubtotal,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'payment_method' => $validated['payment_method'],
                'payment_status' => $validated['payment_status'],
                'payment_type_detail' => $isPaid
                    ? ($validated['payment_method'] === 'midtrans' ? 'qris_kasir' : 'cash_kasir')
                    : null,
                'order_status' => 'received',
                'paid_at' => $isPaid ? now() : null,
            ]);

            foreach ($preparedItems as $itemData) {
                $orderItem = OrderItem::create([
                    'order_id' => $order->id,
                    'menu_id' => $itemData['menu']->id,
                    'quantity' => $itemData['quantity'],
                    'base_price' => (int) $itemData['menu']->base_price,
                    'subtotal' => $itemData['subtotal'],
                    'kitchen_notes' => $itemData['kitchen_notes'] ?: null,
                ]);

                foreach ($itemData['options'] as $option) {
                    OrderItemModifier::create([
                        'order_item_id' => $orderItem->id,
                        'modifier_option_id' => $option->id,
                        'modifier_name' => $option->name,
                        'extra_price' => (int) $option->extra_price,
                    ]);
                }

                $itemData['menu']->decrementStock($itemData['quantity']);
            }

            if ($order->table_id) {
                Table::where('id', $order->table_id)->update(['status' => 'occupied']);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'total_amount' => $order->total_amount,
                'receipt_url' => route('pos.orders.receipt', $order),
                'kds_print_url' => route('kds.orders.print', $order),
            ], 201);
        } catch (Throwable $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Terjadi kesalahan saat menyimpan pesanan kasir.',
            ], 500);
        }
    }

    /**
     * Lunasi satu tagihan pesanan di kasir (Tunai atau EDC/QRIS konter).
     */
    public function settleOrder(Request $request, Order $order): JsonResponse
    {
        $validated = $request->validate([
            'payment_method' => ['nullable', 'in:cash,midtrans'],
        ]);

        $method = $validated['payment_method'] ?? $order->payment_method;

        $order->update([
            'payment_method' => $method,
            'payment_status' => 'paid',
            'payment_type_detail' => $method === 'midtrans' ? 'qris_kasir' : 'cash_kasir',
            'paid_at' => $order->paid_at ?? now(),
            'order_status' => $order->order_status === 'pending' ? 'received' : $order->order_status,
        ]);

        return response()->json([
            'success' => true,
            'order_number' => $order->order_number,
            'receipt_url' => route('pos.orders.receipt', $order),
        ]);
    }

    /**
     * Lunasi seluruh tagihan aktif belum bayar pada satu meja sekaligus.
     */
    public function settleTable(Request $request, Table $table): JsonResponse
    {
        $validated = $request->validate([
            'payment_method' => ['nullable', 'in:cash,midtrans'],
        ]);

        $unpaidOrders = Order::where('table_id', $table->id)
            ->where('payment_status', 'unpaid')
            ->where('order_status', '!=', 'cancelled')
            ->get();

        if ($unpaidOrders->isEmpty()) {
            return response()->json([
                'message' => "Tidak ada tagihan belum dibayar di Meja {$table->table_number}.",
            ], 422);
        }

        $totalSettled = 0;
        $method = $validated['payment_method'] ?? 'cash';

        DB::transaction(function () use ($unpaidOrders, $method, &$totalSettled) {
            foreach ($unpaidOrders as $order) {
                $totalSettled += (int) $order->total_amount;
                $order->update([
                    'payment_method' => $method,
                    'payment_status' => 'paid',
                    'payment_type_detail' => $method === 'midtrans' ? 'qris_kasir' : 'cash_kasir',
                    'paid_at' => $order->paid_at ?? now(),
                    'order_status' => $order->order_status === 'pending' ? 'received' : $order->order_status,
                ]);
            }
        });

        $latestOrder = $unpaidOrders->sortByDesc('id')->first();

        return response()->json([
            'success' => true,
            'settled_count' => $unpaidOrders->count(),
            'total_settled' => $totalSettled,
            'receipt_url' => $latestOrder ? route('pos.orders.receipt', $latestOrder) : null,
        ]);
    }

    /**
     * Kosongkan meja setelah seluruh tagihan lunas dan tamu selesai makan.
     */
    public function releaseTable(Table $table): JsonResponse
    {
        $hasUnpaid = Order::where('table_id', $table->id)
            ->where('payment_status', 'unpaid')
            ->where('order_status', '!=', 'cancelled')
            ->exists();

        if ($hasUnpaid) {
            return response()->json([
                'message' => "Meja {$table->table_number} masih memiliki tagihan belum dibayar. Lunasi terlebih dahulu.",
            ], 422);
        }

        DB::transaction(function () use ($table) {
            Order::where('table_id', $table->id)
                ->whereIn('order_status', ['pending', 'received', 'cooking', 'ready'])
                ->update(['order_status' => 'completed']);

            $table->update(['status' => 'available']);
        });

        return response()->json([
            'success' => true,
            'message' => "Seluruh pesanan aktif di Meja {$table->table_number} telah ditandai selesai.",
        ]);
    }

    /**
     * Halaman struk pembayaran resmi untuk tamu (80mm / A6 Print) beserta QR Tracking opsional.
     */
    public function printReceipt(Order $order): View
    {
        $order->load(['table', 'items.menu', 'items.modifiers']);
        $trackingUrl = route('customer.tracking', ['order' => $order, 'from' => 'receipt']);

        $renderer = new ImageRenderer(
            new RendererStyle(128, 1),
            new SvgImageBackEnd()
        );
        $trackingQrSvg = (new Writer($renderer))->writeString($trackingUrl);

        return view('pos.receipt-print', compact('order', 'trackingUrl', 'trackingQrSvg'));
    }

    /**
     * Menyusun payload real-time operasional kasir.
     */
    private function buildPosState(): array
    {
        $activeOrders = Order::with(['table', 'items.menu', 'items.modifiers'])
            ->where('order_status', '!=', 'cancelled')
            ->where(function ($q) {
                $q->whereIn('order_status', ['pending', 'received', 'cooking', 'ready'])
                    ->orWhere(function ($sub) {
                        $sub->where('payment_status', 'unpaid')
                            ->whereDate('created_at', today());
                    });
            })
            ->orderBy('created_at', 'desc')
            ->get();

        $tables = Table::orderBy('table_number')->get();

        $mappedTables = $tables->map(function (Table $table) use ($activeOrders) {
            $tableOrders = $activeOrders->where('table_id', $table->id)->values();
            $unpaid = $tableOrders->where('payment_status', 'unpaid');

            return [
                'id' => $table->id,
                'table_number' => $table->table_number,
                'floor' => $table->floor,
                'capacity' => (int) $table->capacity,
                'status' => $table->status,
                'active_count' => $tableOrders->count(),
                'unpaid_count' => $unpaid->count(),
                'unpaid_total' => (int) $unpaid->sum('total_amount'),
                'orders' => $tableOrders->map(fn (Order $o) => $this->formatOrderSummary($o))->all(),
            ];
        })->values()->all();

        $unpaidBills = $activeOrders
            ->where('payment_status', 'unpaid')
            ->sortBy('created_at')
            ->values()
            ->map(fn (Order $o) => $this->formatOrderSummary($o))
            ->all();

        $recentOrders = Order::with(['table', 'items.menu', 'items.modifiers'])
            ->whereDate('created_at', today())
            ->orderBy('id', 'desc')
            ->limit(25)
            ->get()
            ->map(fn (Order $o) => $this->formatOrderSummary($o))
            ->values()
            ->all();

        $todayPaidRevenue = (int) Order::where('payment_status', 'paid')
            ->whereDate('created_at', today())
            ->sum('total_amount');

        $readyCount = $activeOrders->where('order_status', 'ready')->count();
        $activeTablesCount = collect($mappedTables)->where('active_count', '>', 0)->count();

        return [
            'tables' => $mappedTables,
            'unpaid_bills' => $unpaidBills,
            'recent_orders' => $recentOrders,
            'menu_stocks' => Menu::pluck('stock', 'id')->toArray(),
            'menu_availabilities' => Menu::pluck('is_available', 'id')->map(fn ($v) => (bool) $v)->toArray(),
            'stats' => [
                'today_revenue' => $todayPaidRevenue,
                'unpaid_count' => count($unpaidBills),
                'occupied_tables' => $activeTablesCount,
                'total_tables' => $tables->count(),
                'ready_count' => $readyCount,
            ],
        ];
    }

    private function formatOrderSummary(Order $order): array
    {
        return [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'order_type' => $order->order_type,
            'service_label' => $order->service_label,
            'table_id' => $order->table_id,
            'table_number' => $order->table?->table_number,
            'floor' => $order->table?->floor,
            'takeaway_number' => $order->takeaway_number,
            'customer_name' => $order->customer_name,
            'subtotal' => (int) $order->subtotal,
            'tax_amount' => (int) $order->tax_amount,
            'total_amount' => (int) $order->total_amount,
            'payment_method' => $order->payment_method,
            'payment_status' => $order->payment_status,
            'order_status' => $order->order_status,
            'time_label' => $order->created_at->format('H:i'),
            'elapsed_minutes' => (int) $order->created_at->diffInMinutes(now()),
            'receipt_url' => route('pos.orders.receipt', $order),
            'kds_print_url' => route('kds.orders.print', $order),
            'items' => $order->items->map(function ($item) {
                return [
                    'id' => $item->id,
                    'menu_name' => $item->menu?->name ?? 'Menu',
                    'quantity' => (int) $item->quantity,
                    'subtotal' => (int) $item->subtotal,
                    'kitchen_notes' => $item->kitchen_notes,
                    'modifiers' => $item->modifiers->pluck('modifier_name')->values()->all(),
                ];
            })->values()->all(),
        ];
    }
}
