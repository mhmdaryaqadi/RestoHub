@extends('layouts.customer')

@section('title', 'Pindai QR Meja — RestoHub')

@section('content')
    <div class="flex-1 flex flex-col items-center justify-center px-6 py-16 text-center">
        <div class="w-20 h-20 rounded-3xl bg-slate-100 border border-slate-200 flex items-center justify-center mb-6">
            <svg class="w-10 h-10 text-slate-800" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0 1 3.75 9.375v-4.5ZM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 0 1-1.125-1.125v-4.5ZM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0 1 13.5 9.375v-4.5Z"/>
                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 14.625h2.25v2.25H13.5v-2.25Zm4.5 0h2.25v2.25H18v-2.25Zm-4.5 4.5h2.25v2.25H13.5v-2.25Zm4.5 0h2.25v2.25H18v-2.25Zm-2.25-2.25h2.25v2.25h-2.25v-2.25Z"/>
            </svg>
        </div>

        @if ($invalid)
            <span class="px-3 py-1 rounded-full text-xs font-semibold bg-rose-100 text-rose-700 mb-3">
                QR Code Tidak Valid
            </span>
            <h1 class="text-xl font-bold text-slate-900">Meja Tidak Ditemukan</h1>
            <p class="text-sm text-slate-500 mt-2 max-w-sm">
                Kode meja yang Anda akses tidak terdaftar pada sistem. Silakan pindai ulang stiker QR Code resmi yang tertempel di meja Anda.
            </p>
        @else
            <span class="px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 mb-3">
                RestoHub Dine-In
            </span>
            <h1 class="text-xl font-bold text-slate-900">Pindai QR Code Meja</h1>
            <p class="text-sm text-slate-500 mt-2 max-w-sm">
                Arahkan kamera HP atau Tablet Anda ke stiker QR Code yang tersedia di meja untuk melihat daftar menu dan memesan langsung tanpa antre.
            </p>
        @endif

        <div class="mt-8 p-4 rounded-2xl bg-slate-50 border border-slate-200 w-full max-w-sm text-left">
            <p class="text-xs font-semibold text-slate-700">Langkah Pemesanan:</p>
            <ol class="mt-2 space-y-1.5 text-xs text-slate-500 list-decimal list-inside">
                <li>Pindai stiker QR Code pada meja menggunakan kamera.</li>
                <li>Pilih hidangan beserta level pedas atau tambahan topping.</li>
                <li>Konfirmasi pembayaran via QRIS atau Bayar di Kasir.</li>
            </ol>
        </div>
    </div>
@endsection
