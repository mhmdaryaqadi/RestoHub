<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Controllers\MidtransController;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TrackingController extends Controller
{
    /**
     * Menampilkan halaman Live Order Tracking pelanggan.
     */
    public function show(Request $request, Order $order): View
    {
        if ($order->payment_method === 'midtrans' && $order->payment_status === 'unpaid' && MidtransController::isSandboxConfigured()) {
            MidtransController::syncOrderStatus($order);
            $order->refresh();

            $snapReturn = (string) $request->query('snap_return', '');
            if (
                $order->payment_status === 'unpaid'
                && ! config('services.midtrans.is_production')
                && $snapReturn !== ''
                && hash_equals(MidtransController::sandboxFinishSignature($order), $snapReturn)
            ) {
                $order->update([
                    'payment_status' => 'paid',
                    'order_status' => $order->order_status === 'pending' ? 'received' : $order->order_status,
                    'midtrans_transaction_id' => $order->midtrans_transaction_id ?? ('SBX-DANA-' . strtoupper(substr(md5($order->order_number), 0, 8))),
                    'payment_type_detail' => 'e_wallet_sandbox',
                    'paid_at' => $order->paid_at ?? now(),
                ]);
                $order->refresh();
            }
        }

        $receiptOnly = $request->query('from') === 'receipt' || is_null($order->table_id);

        $order->load(['table', 'items.menu', 'items.modifiers']);

        if (! $receiptOnly) {
            $trackedOrders = session('tracked_orders', []);
            if (! is_array($trackedOrders)) {
                $trackedOrders = [];
            }
            if (! in_array($order->order_number, $trackedOrders, true)) {
                $trackedOrders[] = $order->order_number;
            }
            session([
                'last_order_number' => $order->order_number,
                'tracked_orders' => $trackedOrders,
            ]);

            $orders = Order::with(['table', 'items.menu', 'items.modifiers'])
                ->whereIn('order_number', $trackedOrders)
                ->where('table_id', $order->table_id)
                ->orderBy('id', 'asc')
                ->get();

            if ($orders->isEmpty()) {
                $orders = collect([$order]);
            }
        } else {
            $orders = collect([$order]);
        }

        $midtransConfigured = MidtransController::isSandboxConfigured();
        $midtransClientKey = config('services.midtrans.client_key');
        $snapJsUrl = MidtransController::snapJsUrl();
        $hasSnapToken = $orders->contains(fn (Order $o) => filled($o->snap_token));

        $simulationQrisSvgs = [];
        foreach ($orders as $ord) {
            if ($ord->payment_method === 'midtrans' && $ord->payment_status === 'unpaid' && ! $ord->snap_token) {
                $simulationQrisSvgs[$ord->id] = MidtransController::generateSimulationQrisSvg($ord);
            }
        }

        return view('customer.tracking', compact(
            'order',
            'orders',
            'receiptOnly',
            'midtransConfigured',
            'midtransClientKey',
            'snapJsUrl',
            'hasSnapToken',
            'simulationQrisSvgs'
        ));
    }

    /**
     * Endpoint polling status pesanan untuk memperbarui stepper di HP pelanggan.
     */
    public function status(Order $order): JsonResponse
    {
        return response()->json([
            'order_number' => $order->order_number,
            'order_status' => $order->order_status,
            'payment_status' => $order->payment_status,
            'payment_method' => $order->payment_method,
            'updated_at' => $order->updated_at?->format('H:i') . ' WIB',
        ]);
    }
}
