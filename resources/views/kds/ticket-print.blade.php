<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tiket Dapur #{{ $order->order_number }} — RestoHub</title>
    <style>
        body { font-family: 'Courier New', monospace; font-size: 12px; width: 76mm; margin: 0 auto; padding: 8px; color: #000; }
        .center { text-align: center; }
        .bold { font-weight: bold; }
        .line { border-top: 1px dashed #000; margin: 6px 0; }
        .row { display: flex; justify-content: space-between; margin: 3px 0; }
        .note { background: #eee; border: 1px solid #000; padding: 4px; margin-top: 3px; font-weight: bold; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="no-print center" style="margin-bottom: 12px;">
        <button onclick="window.print()" style="padding: 6px 14px; font-weight: bold; cursor: pointer;">Cetak Tiket Dapur</button>
    </div>

    <div class="center bold" style="font-size: 15px;">RESTOHUB KITCHEN</div>
    <div class="center">Tiket Produksi Dapur</div>
    <div class="line"></div>

    <div class="row"><span>Nota:</span><span class="bold">#{{ $order->order_number }}</span></div>
    <div class="row">
        <span>Layanan:</span>
        <span class="bold">
            {{ $order->order_type === 'dine_in' ? 'Meja ' . ($order->table?->table_number ?? '-') : 'Bungkus ' . ($order->takeaway_number ?? '') }}
        </span>
    </div>
    <div class="row"><span>Pemesan:</span><span>{{ $order->customer_name }}</span></div>
    <div class="row"><span>Waktu:</span><span>{{ $order->created_at->format('d/m/Y H:i') }}</span></div>
    <div class="line"></div>

    @foreach ($order->items as $item)
        <div style="margin-bottom: 6px;">
            <div class="row bold">
                <span>{{ $item->quantity }}x {{ $item->menu?->name }}</span>
                <span>Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
            </div>
            @if ($item->modifiers->isNotEmpty())
                <div style="font-size: 11px;">+ {{ $item->modifiers->pluck('modifier_name')->implode(', ') }}</div>
            @endif
            @if ($item->kitchen_notes)
                <div class="note">CATATAN: {{ $item->kitchen_notes }}</div>
            @endif
        </div>
    @endforeach

    <div class="line"></div>
    <div class="row"><span>Subtotal</span><span>Rp {{ number_format($order->subtotal, 0, ',', '.') }}</span></div>
    <div class="row"><span>PB1 (10%)</span><span>Rp {{ number_format($order->tax_amount, 0, ',', '.') }}</span></div>
    <div class="row bold" style="font-size: 14px;"><span>TOTAL</span><span>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span></div>
    <div class="row"><span>Status:</span><span class="bold">{{ strtoupper($order->payment_status) }} ({{ strtoupper($order->payment_method) }})</span></div>
    <div class="line"></div>
    <div class="center">--- FIFO KITCHEN TICKET ---</div>
</body>
</html>
