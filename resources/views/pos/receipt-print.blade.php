<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Pembayaran {{ $order->order_number }} — RestoHub</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #ffffff !important; padding: 0 !important; }
            .receipt-sheet { border: none !important; box-shadow: none !important; width: 80mm !important; max-width: 80mm !important; }
        }
    </style>
</head>
<body class="bg-slate-100 min-h-screen py-8 px-4 flex flex-col items-center justify-start text-slate-900 antialiased">
    <div class="no-print mb-5 flex items-center gap-3">
        <button onclick="window.print()" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800 cursor-pointer shadow-sm">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-4 h-4">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0 1 10.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0 .229 2.523a1.125 1.125 0 0 1-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0 0 21 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 0 0-1.913-.247M6.34 18H5.25A2.25 2.25 0 0 1 3 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 0 1 1.913-.247m10.5 0a48.536 48.536 0 0 0-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5Zm-3 0h.008v.008H15V10.5Z" />
            </svg>
            Cetak Struk Tamu
        </button>
        <a href="{{ route('pos.terminal') }}" class="px-4 py-2.5 rounded-xl bg-white border border-slate-300 text-slate-700 text-sm font-semibold hover:bg-slate-50">
            Kembali ke POS
        </a>
    </div>

    <div class="receipt-sheet bg-white w-full max-w-[360px] rounded-2xl border border-slate-200 shadow-lg p-6 text-[13px]">
        <div class="text-center border-b border-dashed border-slate-300 pb-4">
            <h1 class="text-xl font-extrabold tracking-tight text-slate-900">RestoHub</h1>
            <p class="text-[11px] text-slate-500 mt-0.5">Struk Pembayaran Resmi Pelanggan</p>
            <div class="mt-2 inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $order->payment_status === 'paid' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                {{ $order->payment_status === 'paid' ? 'LUNAS' : 'BELUM BAYAR' }}
            </div>
        </div>

        <div class="py-3 border-b border-dashed border-slate-300 space-y-1 text-xs">
            <div class="flex justify-between">
                <span class="text-slate-500">No. Order</span>
                <span class="font-bold text-slate-900 tabular-nums">{{ $order->order_number }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-slate-500">Tanggal</span>
                <span class="text-slate-700 tabular-nums">{{ $order->created_at->format('d/m/Y H:i') }} WIB</span>
            </div>
            <div class="flex justify-between">
                <span class="text-slate-500">Layanan</span>
                <span class="font-extrabold text-slate-900">
                    {{ $order->service_label }}
                </span>
            </div>
            <div class="flex justify-between">
                <span class="text-slate-500">Pelanggan</span>
                <span class="font-semibold text-slate-900">{{ $order->customer_name }}</span>
            </div>
        </div>

        <div class="py-3 border-b border-dashed border-slate-300 space-y-2.5">
            @foreach ($order->items as $item)
                <div>
                    <div class="flex justify-between items-start gap-2">
                        <span class="font-semibold text-slate-900">
                            <span class="tabular-nums">{{ $item->quantity }}x</span> {{ $item->menu?->name ?? 'Menu' }}
                        </span>
                        <span class="font-semibold text-slate-900 tabular-nums shrink-0">
                            Rp {{ number_format($item->subtotal, 0, ',', '.') }}
                        </span>
                    </div>
                    @if ($item->modifiers->isNotEmpty())
                        <p class="text-[11px] text-slate-500 pl-4 mt-0.5">
                            {{ $item->modifiers->pluck('modifier_name')->join(', ') }}
                        </p>
                    @endif
                    @if ($item->kitchen_notes)
                        <p class="text-[11px] text-orange-700 pl-4 mt-0.5">
                            Catatan: {{ $item->kitchen_notes }}
                        </p>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="py-3 border-b border-dashed border-slate-300 space-y-1.5 text-xs">
            <div class="flex justify-between text-slate-600">
                <span>Subtotal Menu</span>
                <span class="tabular-nums">Rp {{ number_format($order->subtotal, 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between text-slate-600">
                <span>Pajak Restoran (PB1 10%)</span>
                <span class="tabular-nums">Rp {{ number_format($order->tax_amount, 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between text-base font-extrabold text-slate-900 pt-1.5">
                <span>Total Bayar</span>
                <span class="tabular-nums">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span>
            </div>
        </div>

        <div class="pt-3 text-center space-y-1 text-xs text-slate-500">
            <p>Metode: <span class="font-semibold text-slate-800">{{ $order->payment_method === 'midtrans' ? 'Midtrans / QRIS' : 'Tunai di Kasir' }}</span></p>
            @if ($order->paid_at)
                <p class="tabular-nums">Dibayar pada {{ $order->paid_at->format('H:i:s') }} WIB</p>
            @endif

            @if (!empty($trackingQrSvg))
                <div class="mt-4 pt-3 border-t border-dashed border-slate-300 flex flex-col items-center">
                    <div class="p-2 bg-white rounded-xl border border-slate-200 inline-block">
                        {!! $trackingQrSvg !!}
                    </div>
                    <p class="mt-2 text-[11px] font-semibold text-slate-700">Scan QR untuk Pantau Progres Dapur</p>
                    <p class="text-[10px] text-slate-400">(Opsional • Makanan diantar sesuai nomor meja / penanda)</p>
                </div>
            @endif

            <p class="pt-3 font-medium text-slate-700">Terima kasih atas kunjungan Anda!</p>
        </div>
    </div>
</body>
</html>
