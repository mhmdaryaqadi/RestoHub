@extends('layouts.customer')

@section('title', 'Pindai QR Meja — RestoHub')

@section('content')
    <div class="flex-1 flex flex-col items-center justify-center px-6 py-16 text-center">
        <div class="w-20 h-20 rounded-3xl bg-orange-50 border border-orange-200 flex items-center justify-center mb-6 shadow-xs">
            <svg class="w-10 h-10 text-[#EA580C]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0 1 3.75 9.375v-4.5ZM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 0 1-1.125-1.125v-4.5ZM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0 1 13.5 9.375v-4.5Z"/>
                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 14.625h2.25v2.25H13.5v-2.25Zm4.5 0h2.25v2.25H18v-2.25Zm-4.5 4.5h2.25v2.25H13.5v-2.25Zm4.5 0h2.25v2.25H18v-2.25Zm-2.25-2.25h2.25v2.25h-2.25v-2.25Z"/>
            </svg>
        </div>

        @if ($invalid)
            <span class="px-3 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-700 mb-3">
                QR Code Tidak Valid
            </span>
            <h1 class="text-2xl font-extrabold text-stone-900 tracking-tight">Meja Tidak Ditemukan</h1>
            <p class="text-sm text-stone-600 mt-2 max-w-sm leading-relaxed">
                Kode meja yang Anda akses tidak terdaftar pada sistem. Silakan pindai ulang stiker QR resmi yang tertempel di meja Anda.
            </p>
        @else
            <span class="px-3 py-1 rounded-full text-xs font-bold bg-orange-100 text-orange-800 mb-3">
                RestoHub Dine-In
            </span>
            <h1 class="text-2xl font-extrabold text-stone-900 tracking-tight">Pindai QR Code Meja</h1>
            <p class="text-sm text-stone-600 mt-2 max-w-sm leading-relaxed">
                Arahkan kamera ponsel atau tablet Anda ke stiker QR di meja untuk membuka buku menu digital dan memesan langsung tanpa antre.
            </p>
        @endif

        <div class="mt-8 p-5 rounded-3xl bg-white border border-stone-200 w-full max-w-sm text-left shadow-xs">
            <p class="text-xs font-extrabold text-stone-800">Cara Pemesanan Cepat</p>
            <ol class="mt-3 space-y-2 text-xs text-stone-600 list-decimal list-inside">
                <li>Pindai stiker QR pada meja menggunakan kamera.</li>
                <li>Pilih hidangan beserta level pedas atau tambahan topping.</li>
                <li>Bayar instan via QRIS/Midtrans atau bayar di kasir.</li>
            </ol>
        </div>
    </div>
@endsection
