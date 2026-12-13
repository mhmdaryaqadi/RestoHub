<?php

namespace App\Http\Controllers;

use App\Models\Order;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class MidtransController extends Controller
{
    public static function isSandboxConfigured(): bool
    {
        return filled(config('services.midtrans.server_key'))
            && filled(config('services.midtrans.client_key'));
    }

    public static function snapBaseUrl(): string
    {
        return config('services.midtrans.is_production')
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
    }

    public static function apiBaseUrl(): string
    {
        return config('services.midtrans.is_production')
            ? 'https://api.midtrans.com/v2'
            : 'https://api.sandbox.midtrans.com/v2';
    }

    public static function snapJsUrl(): string
    {
        return config('services.midtrans.is_production')
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';
    }

    /**
     * Membuat Snap Token dari API Midtrans jika konfigurasi tersedia.
     */
    public static function createSnapToken(Order $order): ?string
    {
        if (! self::isSandboxConfigured()) {
            return null;
        }

        $payload = [
            'transaction_details' => [
                'order_id' => $order->order_number,
                'gross_amount' => (int) $order->total_amount,
            ],
            'customer_details' => [
                'first_name' => $order->customer_name,
            ],
            'callbacks' => [
                'finish' => route('customer.tracking', [
                    'order' => $order,
                    'snap_return' => self::sandboxFinishSignature($order),
                ]),
            ],
        ];

        $response = self::httpClient()->post(self::snapBaseUrl(), $payload);

        if ($response->successful() && $response->json('token')) {
            $token = $response->json('token');
            $order->update(['snap_token' => $token]);

            return $token;
        }

        return null;
    }

    /**
     * Membuat SVG QRIS simulasi jika Midtrans key belum diisi di .env.
     */
    public static function generateSimulationQrisSvg(Order $order): string
    {
        $qrisPayload = sprintf(
            'RESTOHUB-QRIS-SIM|%s|%d',
            $order->order_number,
            $order->total_amount
        );

        $renderer = new ImageRenderer(new RendererStyle(200, 1), new SvgImageBackEnd());

        return (new Writer($renderer))->writeString($qrisPayload);
    }

    /**
     * Webhook resmi dari server Midtrans.
     */
    public function callback(Request $request): JsonResponse
    {
        $serverKey = config('services.midtrans.server_key');
        if (! $serverKey) {
            return response()->json(['message' => 'Midtrans server key not configured'], 400);
        }

        $orderId = (string) $request->input('order_id');
        $statusCode = (string) $request->input('status_code');
        $grossAmount = (string) $request->input('gross_amount');
        $signatureKey = (string) $request->input('signature_key');

        $expectedSignature = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);
        if (! hash_equals($expectedSignature, $signatureKey)) {
            return response()->json(['message' => 'Invalid signature'], 403);
        }

        $order = Order::where('order_number', $orderId)->first();
        if (! $order) {
            return response()->json(['message' => 'Order not found'], 404);
        }

        self::applyMidtransStatus(
            $order,
            (string) $request->input('transaction_status'),
            $request->input('transaction_id'),
            $request->input('payment_type')
        );

        return response()->json(['message' => 'OK']);
    }

    /**
     * Verifikasi status pembayaran (Dual-Mode: API Status Midtrans asli atau Simulasi QRIS).
     */
    public function verifyPayment(Request $request, Order $order): JsonResponse
    {
        if ($order->payment_status === 'paid') {
            return response()->json([
                'payment_status' => $order->payment_status,
                'order_status' => $order->order_status,
                'redirect_url' => route('customer.tracking', $order),
            ]);
        }

        if (self::isSandboxConfigured()) {
            self::syncOrderStatus($order);
        } elseif ($request->boolean('simulate')) {
            $order->update([
                'payment_status' => 'paid',
                'order_status' => $order->order_status === 'pending' ? 'received' : $order->order_status,
                'midtrans_transaction_id' => 'SIM-QRIS-' . strtoupper(Str::random(8)),
                'payment_type_detail' => 'qris',
                'paid_at' => now(),
            ]);
        }

        $order->refresh();

        return response()->json([
            'payment_status' => $order->payment_status,
            'order_status' => $order->order_status,
            'redirect_url' => route('customer.tracking', $order),
        ]);
    }

    public static function syncOrderStatus(Order $order): void
    {
        if (! self::isSandboxConfigured() || $order->payment_status === 'paid') {
            return;
        }

        $response = self::httpClient()
            ->get(self::apiBaseUrl() . '/' . $order->order_number . '/status');

        if ($response->successful()) {
            self::applyMidtransStatus(
                $order,
                (string) $response->json('transaction_status'),
                $response->json('transaction_id'),
                $response->json('payment_type')
            );
        }
    }

    private static function applyMidtransStatus(
        Order $order,
        string $txStatus,
        ?string $txId,
        ?string $paymentType
    ): void {
        if (in_array($txStatus, ['settlement', 'capture'], true)) {
            $order->update([
                'payment_status' => 'paid',
                'order_status' => $order->order_status === 'pending' ? 'received' : $order->order_status,
                'midtrans_transaction_id' => $txId,
                'payment_type_detail' => $paymentType ?? 'qris',
                'paid_at' => $order->paid_at ?? now(),
            ]);
        } elseif ($txStatus === 'expire') {
            $order->update([
                'payment_status' => 'expired',
                'midtrans_transaction_id' => $txId,
            ]);
        } elseif (in_array($txStatus, ['cancel', 'deny'], true)) {
            $order->update([
                'payment_status' => 'failed',
                'midtrans_transaction_id' => $txId,
            ]);
        }
    }

    public static function sandboxFinishSignature(Order $order): string
    {
        return hash_hmac('sha256', $order->order_number . '|' . $order->id, (string) config('app.key'));
    }

    private static function httpClient()
    {
        $client = Http::withBasicAuth(config('services.midtrans.server_key'), '')
            ->acceptJson()
            ->timeout(15);

        if (app()->environment('local')) {
            $client->withoutVerifying();
        }

        return $client;
    }
}
