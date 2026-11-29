<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR Code Meja {{ $table->table_number }} — RestoHub</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #ffffff !important; padding: 0 !important; }
            .tent-card { box-shadow: none !important; border: 1px dashed #cbd5e1 !important; }
        }
    </style>
</head>
<body class="bg-[#FAF9F6] text-stone-900 min-h-screen flex flex-col items-center justify-center p-6 antialiased">
    <div class="no-print mb-6 flex flex-wrap items-center justify-center gap-3">
        <button onclick="window.print()" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#EA580C] text-white text-sm font-semibold shadow-sm hover:bg-orange-700 transition cursor-pointer">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-4 h-4">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0 1 10.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0 .229 2.523a1.125 1.125 0 0 1-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0 0 21 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 0 0-1.913-.247M6.34 18H5.25A2.25 2.25 0 0 1 3 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 0 1 1.913-.247m10.5 0a48.536 48.536 0 0 0-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5Zm-3 0h.008v.008H15V10.5Z" />
            </svg>
            Cetak Table Tent QR
        </button>
        <a href="{{ url('/admin/tables') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white border border-stone-200 text-stone-700 text-sm font-semibold hover:bg-stone-50 transition">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-4 h-4">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
            </svg>
            Kembali ke Admin
        </a>
    </div>

    <div class="tent-card bg-white w-full max-w-[360px] rounded-[28px] border border-stone-200 shadow-xl overflow-hidden text-center">
        <div class="bg-stone-900 text-white px-6 py-5">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 text-orange-300 text-xs font-semibold mb-2">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-3.5 h-3.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0 1 3.75 9.375v-4.5ZM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 0 1-1.125-1.125v-4.5ZM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0 1 13.5 9.375v-4.5Z" />
                </svg>
                RestoHub Self-Order
            </div>
            <h1 class="text-4xl font-extrabold tracking-tight tabular-nums">Meja {{ $table->table_number }}</h1>
            <p class="text-xs text-stone-300 mt-1">{{ $table->floor }} • Kapasitas {{ $table->capacity }} Orang</p>
        </div>

        <div class="px-6 py-7">
            <div class="p-4 bg-[#FAF9F6] rounded-2xl border border-stone-200 inline-block">
                {!! $qrSvg !!}
            </div>

            <div class="mt-5">
                <p class="text-base font-bold text-stone-900">Pindai untuk Buka Buku Menu</p>
                <p class="text-xs text-stone-500 mt-1.5 leading-relaxed">
                    Arahkan kamera ponsel Anda ke kode QR di atas, pilih menu favorit, dan bayar langsung dari meja Anda.
                </p>
            </div>

            <div class="mt-5 pt-4 border-t border-stone-100 flex items-center justify-center gap-4 text-[11px] font-medium text-stone-500">
                <span>1. Scan QR</span>
                <span class="text-stone-300">•</span>
                <span>2. Pesan Menu</span>
                <span class="text-stone-300">•</span>
                <span>3. Bayar QRIS / Kasir</span>
            </div>

            <p class="mt-4 text-[10px] text-stone-400 break-all font-mono">{{ $orderUrl }}</p>
        </div>
    </div>
</body>
</html>
