<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tiket Dapur {{ $order->order_number }} — RestoHub</title>
    <style>
        body { font-family: 'Courier New', monospace; font-size: 13px; width: 76mm; margin: 0 auto; padding: 10px; color: #000; }
        .center { text-align: center; }
        .bold { font-weight: bold; }
        .line { border-top: 1px dashed #000; margin: 8px 0; }
        .row { display: flex; justify-content: space-between; margin: 3px 0; }
        .item-title { font-size: 15px; font-weight: bold; }
        .mods { font-size: 12px; padding-left: 14px; margin-top: 2px; }
        .note { background: #000; color: #fff; padding: 4px 6px; margin-top: 4px; font-weight: bold; font-size: 12px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="no-print center" style="margin-bottom: 12px;">
        <button onclick="window.print()" style="padding: 6px 14px; font-weight: bold; cursor: pointer;">Cetak Tiket Dapur</button>
    </div>

    <div class="center bold" style="font-size: 16px;">RESTOHUB KITCHEN</div>
    <div class="center" style="font-size: 11px;">TIKET PRODUKSI DAPUR (TANPA HARGA)</div>
    <div class="line"></div>

    <div class="row"><span>No. Order:</span><span class="bold">{{ $order->order_number }}</span></div>
    <div class="row">
        <span>Layanan:</span>
        <span class="bold" style="font-size: 15px;">
            {{ $order->order_type === 'dine_in' ? 'MEJA ' . ($order->table?->table_number ?? '-') : 'BUNGKUS ' . ($order->takeaway_number ?? '') }}
        </span>
    </div>
    <div class="row"><span>Pemesan:</span><span>{{ $order->customer_name }}</span></div>
    <div class="row"><span>Masuk:</span><span>{{ $order->created_at->format('d/m/Y H:i') }} WIB</span></div>
    <div class="line"></div>

    @foreach ($order->items as $item)
        <div style="margin-bottom: 10px;">
            <div class="item-title">{{ $item->quantity }}x {{ $item->menu?->name }}</div>
            @if ($item->modifiers->isNotEmpty())
                <div class="mods">+ {{ $item->modifiers->pluck('modifier_name')->implode(', ') }}</div>
            @endif
            @if ($item->kitchen_notes)
                <div class="note">CATATAN: {{ strtoupper($item->kitchen_notes) }}</div>
            @endif
        </div>
    @endforeach

    <div class="line"></div>
    <div class="center bold">--- FIFO KITCHEN DOCKET ---</div>
</body>
</html>
