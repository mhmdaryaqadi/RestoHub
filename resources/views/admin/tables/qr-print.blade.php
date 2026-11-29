<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR Code Meja {{ $table->table_number }} — RestoHub</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #ffffff !important; }
        }
    </style>
</head>
<body class="bg-slate-100 min-h-screen flex flex-col items-center justify-center p-6">
    <div class="no-print mb-5 flex items-center gap-3">
        <button onclick="window.print()" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800 cursor-pointer">
            Cetak Stiker QR
        </button>
        <a href="{{ url('/admin/tables') }}" class="px-4 py-2 rounded-xl bg-white border border-slate-300 text-slate-700 text-sm font-medium hover:bg-slate-50">
            Kembali ke Admin
        </a>
    </div>

    <div class="bg-white w-full max-w-sm rounded-3xl border-2 border-slate-900 p-8 text-center shadow-lg">
        <p class="text-xs font-bold tracking-widest uppercase text-slate-500">RestoHub Self-Order</p>
        <h1 class="text-3xl font-extrabold text-slate-900 mt-1">MEJA {{ $table->table_number }}</h1>
        <p class="text-sm text-slate-500 mt-0.5">{{ $table->floor }} • Kapasitas {{ $table->capacity }} Orang</p>

        <div class="my-6 flex justify-center">
            <div class="p-3 bg-white rounded-2xl border border-slate-200 inline-block">
                {!! $qrSvg !!}
            </div>
        </div>

        <p class="text-sm font-semibold text-slate-800">Scan QR untuk Memesan Menu</p>
        <p class="text-xs text-slate-500 mt-1">Arahkan kamera HP atau Tablet Anda ke kode QR di atas tanpa perlu mengunduh aplikasi.</p>

        <div class="mt-5 pt-4 border-t border-slate-100">
            <p class="text-[11px] text-slate-400 break-all font-mono">{{ $orderUrl }}</p>
        </div>
    </div>
</body>
</html>
