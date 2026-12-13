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

        $order->load(['table', 'items.menu', 'items.modifiers']);

        $receiptOnly = $request->query('from') === 'receipt' || is_null($order->table_id);

        if (! $receiptOnly) {
            session(['last_order_number' => $order->order_number]);
        }

        $midtransConfigured = MidtransController::isSandboxConfigured();
        $midtransClientKey = config('services.midtrans.client_key');
        $snapJsUrl = MidtransController::snapJsUrl();
        $simulationQrisSvg = ($order->payment_method === 'midtrans' && $order->payment_status === 'unpaid' && ! $order->snap_token)
            ? MidtransController::generateSimulationQrisSvg($order)
            : null;

        return view('customer.tracking', compact(
            'order',
            'receiptOnly',
            'midtransConfigured',
            'midtransClientKey',
            'snapJsUrl',
            'simulationQrisSvg'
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
