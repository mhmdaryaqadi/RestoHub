<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Controllers\MidtransController;
use App\Models\Menu;
use App\Models\ModifierOption;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemModifier;
use App\Models\Table;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class OrderController extends Controller
{
    /**
     * Menampilkan halaman Ringkasan Pesanan & Pembayaran (Wireframe Hal 3).
     */
    public function summary(): View|RedirectResponse
    {
        $tableId = session('active_table_id');
        $table = $tableId ? Table::find($tableId) : null;

        if (! $table) {
            return redirect()->route('customer.catalog');
        }

        $midtransConfigured = MidtransController::isSandboxConfigured();
        $midtransClientKey = config('services.midtrans.client_key');
        $snapJsUrl = MidtransController::snapJsUrl();

        return view('customer.summary', compact(
            'table',
            'midtransConfigured',
            'midtransClientKey',
            'snapJsUrl'
        ));
    }

    /**
     * Memvalidasi & menyimpan transaksi pesanan secara atomik ke database.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'table_token' => ['required', 'string', 'exists:tables,qr_token'],
            'customer_name' => ['required', 'string', 'max:100'],
            'payment_method' => ['required', 'in:cash,midtrans'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_id' => ['required', 'integer', 'exists:menus,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:50'],
            'items.*.option_ids' => ['nullable', 'array'],
            'items.*.option_ids.*' => ['integer', 'exists:modifier_options,id'],
            'items.*.kitchen_notes' => ['nullable', 'string', 'max:100'],
        ]);

        $table = Table::where('qr_token', $validated['table_token'])->firstOrFail();

        DB::beginTransaction();

        try {
            $orderSubtotal = 0;
            $preparedItems = [];

            foreach ($validated['items'] as $line) {
                $menu = Menu::whereKey($line['menu_id'])->lockForUpdate()->firstOrFail();
                $qty = (int) $line['quantity'];

                if (! $menu->hasSufficientStock($qty)) {
                    DB::rollBack();
                    $msg = ($menu->stock !== null && $menu->stock > 0)
                        ? "Stok \"{$menu->name}\" tersisa {$menu->stock} porsi."
                        : "Menu \"{$menu->name}\" baru saja habis. Silakan hapus atau ganti menu lain.";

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

                $extraPerUnit = (int) $options->sum('extra_price');
                $unitPrice = (int) $menu->base_price + $extraPerUnit;
                $lineSubtotal = $unitPrice * (int) $line['quantity'];
                $orderSubtotal += $lineSubtotal;

                $preparedItems[] = [
                    'menu' => $menu,
                    'quantity' => (int) $line['quantity'],
                    'subtotal' => $lineSubtotal,
                    'kitchen_notes' => isset($line['kitchen_notes']) ? trim((string) $line['kitchen_notes']) : null,
                    'options' => $options,
                ];
            }

            $taxAmount = (int) round($orderSubtotal * 0.10);
            $totalAmount = $orderSubtotal + $taxAmount;

            $order = Order::create([
                'order_number' => $this->generateOrderNumber(),
                'order_type' => 'dine_in',
                'table_id' => $table->id,
                'customer_name' => trim($validated['customer_name']),
                'subtotal' => $orderSubtotal,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'payment_method' => $validated['payment_method'],
                'payment_status' => 'unpaid',
                'order_status' => 'pending',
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

                foreach ($itemData['options'] as $opt) {
                    OrderItemModifier::create([
                        'order_item_id' => $orderItem->id,
                        'modifier_name' => $opt->name,
                        'extra_price' => (int) $opt->extra_price,
                    ]);
                }

                $itemData['menu']->decrementStock($itemData['quantity']);
            }

            $table->update(['status' => 'occupied']);

            $snapToken = null;
            $simulationQrisSvg = null;
            $midtransMode = 'none';

            if ($validated['payment_method'] === 'midtrans') {
                if (MidtransController::isSandboxConfigured()) {
                    $snapToken = MidtransController::createSnapToken($order);
                    $midtransMode = $snapToken ? 'sandbox' : 'simulation';
                } else {
                    $midtransMode = 'simulation';
                }

                if ($midtransMode === 'simulation') {
                    $simulationQrisSvg = MidtransController::generateSimulationQrisSvg($order);
                }
            }

            DB::commit();

            $trackedOrders = session('tracked_orders', []);
            if (! is_array($trackedOrders)) {
                $trackedOrders = [];
            }
            if (! in_array($order->order_number, $trackedOrders, true)) {
                $trackedOrders[] = $order->order_number;
            }

            session([
                'active_table_id' => $table->id,
                'active_table_number' => $table->table_number,
                'active_table_token' => $table->qr_token,
                'last_order_number' => $order->order_number,
                'tracked_orders' => $trackedOrders,
            ]);

            return response()->json([
                'order_number' => $order->order_number,
                'total_amount' => $order->total_amount,
                'payment_method' => $order->payment_method,
                'midtrans_mode' => $midtransMode,
                'snap_token' => $snapToken,
                'simulation_qris_svg' => $simulationQrisSvg,
                'verify_url' => route('orders.verify-payment', $order),
                'redirect_url' => route('customer.tracking', $order),
            ], 201);
        } catch (Throwable $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Terjadi kesalahan saat memproses pesanan. Silakan coba kembali.',
            ], 500);
        }
    }

    private function generateOrderNumber(): string
    {
        $nextNumber = (int) (Order::max('id') ?? 0) + 1;

        return 'ORD-' . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }
}
