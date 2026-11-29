@extends('layouts.customer')

@section('title', 'Lacak Pesanan #' . $order->order_number . ' | RestoHub')

@section('content')
@if ($midtransConfigured)
    <script src="{{ $snapJsUrl }}" data-client-key="{{ $midtransClientKey }}"></script>
@endif

<div
    x-data="trackingApp({
        orderNumber: @js($order->order_number),
        initialOrderStatus: @js($order->order_status),
        initialPaymentStatus: @js($order->payment_status),
        paymentMethod: @js($order->payment_method),
        statusUrl: @js(route('customer.tracking.status', $order)),
        verifyUrl: @js(route('orders.verify-payment', $order)),
        snapToken: @js($order->snap_token),
        csrfToken: @js(csrf_token())
    })"
    x-init="init()"
    class="flex flex-col flex-1"
>
    {{-- Top Sticky Header --}}
    <header class="sticky top-0 z-20 bg-white/95 backdrop-blur border-b border-slate-100 px-4 py-3.5">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-slate-100 border border-slate-200 flex items-center justify-center">
                    <svg class="w-5 h-5 text-slate-800" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
                    </svg>
                </div>
                <div>
                    <p class="text-[11px] font-bold tracking-wider uppercase text-slate-400">
                        MEJA {{ $order->table?->table_number ?? 'TAKEAWAY' }}
                    </p>
                    <h1 class="text-base font-bold text-slate-900 leading-tight">Live Order Tracking</h1>
                </div>
            </div>
            <span
                :class="paymentStatus === 'paid' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-700 border-amber-200'"
                class="px-2.5 py-1 rounded-full text-[11px] font-bold border"
                x-text="paymentStatus === 'paid' ? 'Lunas' : 'Belum Bayar'"
            ></span>
        </div>
    </header>

    <div class="px-4 pt-4 space-y-4">
        {{-- Hero Status Card --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-5 text-center space-y-2.5">
            <div class="w-12 h-12 rounded-2xl bg-slate-900 text-white flex items-center justify-center mx-auto">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/>
                </svg>
            </div>
            <h2 class="text-lg font-extrabold text-slate-900">Pesanan Terkirim!</h2>
            <div>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-100 text-xs font-semibold text-slate-700">
                    <span class="w-1.5 h-1.5 rounded-full bg-slate-900"></span>
                    Meja {{ $order->table?->table_number ?? '-' }} • {{ $order->order_type === 'dine_in' ? 'Dine-in' : 'Takeaway' }}
                </span>
            </div>
            <div class="rounded-xl bg-slate-50 border border-slate-200 p-3 mt-2">
                <p class="text-sm font-extrabold text-slate-900">ID: #{{ $order->order_number }}</p>
                <p class="text-xs text-slate-500 mt-0.5">
                    Waktu: {{ $order->created_at->format('H:i') }} WIB • Pemesan: {{ $order->customer_name }}
                </p>
            </div>
        </div>

        {{-- Unpaid Midtrans Prompt --}}
        <template x-if="paymentMethod === 'midtrans' && paymentStatus !== 'paid'">
            <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 space-y-3 text-center">
                <p class="text-xs font-bold text-amber-900">Menunggu Penyelesaian Pembayaran Digital</p>
                @if ($simulationQrisSvg)
                    <div class="flex justify-center">
                        <div class="p-2 bg-white rounded-xl border border-amber-200 inline-block">
                            {!! $simulationQrisSvg !!}
                        </div>
                    </div>
                @endif
                <div class="flex flex-col sm:flex-row gap-2 justify-center">
                    <template x-if="snapToken && window.snap">
                        <button type="button" @click="reopenSnap()" class="px-4 py-2.5 rounded-xl bg-slate-900 text-white text-xs font-bold cursor-pointer">
                            Buka Pop-up Pembayaran Midtrans
                        </button>
                    </template>
                    <button type="button" @click="checkOrSimulatePayment()" class="px-4 py-2.5 rounded-xl bg-emerald-600 text-white text-xs font-bold cursor-pointer">
                        <span x-text="snapToken ? 'Cek Status Pembayaran' : 'Simulasikan QRIS Lunas'"></span>
                    </button>
                </div>
            </div>
        </template>

        {{-- Live Progress Stepper (Wireframe Hal 4) --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-4 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-bold text-slate-900">Proses Pesanan</h3>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700">Status Langsung</span>
            </div>

            <div class="space-y-3">
                {{-- Step 1 --}}
                <div
                    :class="stepLevel >= 1 ? 'border-slate-900 bg-slate-50' : 'border-slate-200 bg-white opacity-60'"
                    class="rounded-2xl border p-3.5 transition"
                >
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-sm font-bold text-slate-900">1. Pesanan Diterima</p>
                        <span x-show="stepLevel === 1" class="px-2 py-0.5 text-[10px] font-bold rounded bg-slate-900 text-white">AKTIF</span>
                        <span x-show="stepLevel > 1" x-cloak class="px-2 py-0.5 text-[10px] font-bold rounded bg-emerald-100 text-emerald-700">SELESAI</span>
                    </div>
                    <p class="text-xs text-slate-500 mt-1" x-text="paymentStatus === 'paid' ? 'Pembayaran terverifikasi dan tiket masuk antrean dapur.' : 'Menunggu konfirmasi pembayaran di kasir.'"></p>
                </div>

                {{-- Step 2 --}}
                <div
                    :class="stepLevel === 2 ? 'border-slate-900 bg-slate-50' : (stepLevel > 2 ? 'border-emerald-200 bg-emerald-50/40' : 'border-slate-200 bg-white opacity-60')"
                    class="rounded-2xl border p-3.5 transition"
                >
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-sm font-bold text-slate-900">2. Sedang Dimasak Dapur</p>
                        <span x-show="stepLevel === 2" x-cloak class="px-2 py-0.5 text-[10px] font-bold rounded bg-amber-500 text-white">DIMASAK</span>
                        <span x-show="stepLevel > 2" x-cloak class="px-2 py-0.5 text-[10px] font-bold rounded bg-emerald-100 text-emerald-700">SELESAI</span>
                    </div>
                    <p class="text-xs text-slate-500 mt-1">Juru masak sedang menyiapkan hidangan pesanan Anda (Estimasi 10–15 menit).</p>
                </div>

                {{-- Step 3 --}}
                <div
                    :class="stepLevel >= 3 ? 'border-emerald-600 bg-emerald-50' : 'border-slate-200 bg-white opacity-60'"
                    class="rounded-2xl border p-3.5 transition"
                >
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-sm font-bold text-slate-900">3. Makanan Siap Disajikan</p>
                        <span x-show="stepLevel === 3" x-cloak class="px-2 py-0.5 text-[10px] font-bold rounded bg-emerald-600 text-white">SIAP SAJI</span>
                        <span x-show="stepLevel >= 4" x-cloak class="px-2 py-0.5 text-[10px] font-bold rounded bg-emerald-700 text-white">TERKIRIM</span>
                    </div>
                    <p class="text-xs text-slate-500 mt-1">Pelayan akan segera mengantarkan hidangan langsung ke Meja {{ $order->table?->table_number ?? '-' }}.</p>
                </div>
            </div>
        </div>

        {{-- Cash Instruction --}}
        <template x-if="paymentMethod === 'cash' && paymentStatus !== 'paid'">
            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-3.5 flex items-center gap-3 text-xs text-slate-700">
                <span class="w-6 h-6 rounded-full border border-slate-400 flex items-center justify-center font-bold shrink-0">i</span>
                <span>Silakan menuju kasir dengan menyebutkan nomor nota <strong>#{{ $order->order_number }}</strong> untuk pembayaran tunai.</span>
            </div>
        </template>

        {{-- Accordion Rincian Pesanan --}}
        <div class="rounded-2xl border border-slate-200 bg-white overflow-hidden">
            <button
                type="button"
                @click="showDetails = !showDetails"
                class="w-full p-4 flex items-center justify-between text-left cursor-pointer hover:bg-slate-50"
            >
                <div>
                    <p class="text-sm font-bold text-slate-900">Lihat Rincian Pesanan</p>
                    <p class="text-xs text-slate-500">{{ $order->items->count() }} Menu • Rp {{ number_format($order->total_amount, 0, ',', '.') }}</p>
                </div>
                <span class="text-slate-500 text-sm font-bold" x-text="showDetails ? '▲' : '▼'"></span>
            </button>

            <div x-show="showDetails" x-cloak class="px-4 pb-4 pt-1 border-t border-slate-100 space-y-2.5">
                @foreach ($order->items as $item)
                    <div class="flex justify-between items-start text-xs pt-2">
                        <div>
                            <p class="font-bold text-slate-900">{{ $item->quantity }}x {{ $item->menu?->name }}</p>
                            @if ($item->modifiers->isNotEmpty())
                                <p class="text-slate-500">{{ $item->modifiers->pluck('modifier_name')->implode(' • ') }}</p>
                            @endif
                            @if ($item->kitchen_notes)
                                <p class="text-amber-700 italic">Catatan: {{ $item->kitchen_notes }}</p>
                            @endif
                        </div>
                        <span class="font-semibold text-slate-900">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                    </div>
                @endforeach
                <div class="pt-2 border-t border-slate-100 space-y-1 text-xs">
                    <div class="flex justify-between text-slate-500">
                        <span>Subtotal</span>
                        <span>Rp {{ number_format($order->subtotal, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-slate-500">
                        <span>Pajak PB1 (10%)</span>
                        <span>Rp {{ number_format($order->tax_amount, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between font-bold text-slate-900 pt-1">
                        <span>Total Tagihan</span>
                        <span>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Add-on Order Button (Wireframe Hal 4) --}}
        @if ($order->table)
            <a
                href="{{ route('customer.catalog', ['token' => $order->table->qr_token]) }}"
                class="w-full py-3.5 rounded-2xl border border-slate-300 bg-slate-100 hover:bg-slate-200 text-slate-900 text-sm font-bold flex items-center justify-center gap-2 transition"
            >
                <span>+</span> Pesan Tambahan Menu
            </a>
        @endif
    </div>

    {{-- Bottom Navigation Bar --}}
    <nav class="fixed bottom-0 left-0 right-0 z-20 bg-white border-t border-slate-200">
        <div class="max-w-md md:max-w-3xl mx-auto grid grid-cols-4 h-14 text-[11px]">
            <a href="{{ $order->table ? route('customer.catalog', ['token' => $order->table->qr_token]) : url('/order') }}" class="flex flex-col items-center justify-center text-slate-500 hover:text-slate-900">
                <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25"/>
                </svg>
                Buku Menu
            </a>
            <a href="{{ url('/checkout') }}" class="flex flex-col items-center justify-center text-slate-500 hover:text-slate-900">
                <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007Z"/>
                </svg>
                Pesanan
            </a>
            <a href="{{ route('customer.tracking', $order) }}" class="flex flex-col items-center justify-center text-slate-900 font-bold">
                <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
                </svg>
                Status Meja
            </a>
            <a href="{{ route('customer.tracking', $order) }}" class="flex flex-col items-center justify-center text-slate-500 hover:text-slate-900">
                <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 14.25l6-6m4.5-3.493V21.75l-3.75-1.5-3.75 1.5-3.75-1.5-3.75 1.5V4.757c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0 1 11.186 0c1.1.128 1.907 1.077 1.907 2.185Z"/>
                </svg>
                Tagihan
            </a>
        </div>
    </nav>
</div>

<script>
function trackingApp(config) {
    return {
        orderNumber: config.orderNumber,
        orderStatus: config.initialOrderStatus,
        paymentStatus: config.initialPaymentStatus,
        paymentMethod: config.paymentMethod,
        statusUrl: config.statusUrl,
        verifyUrl: config.verifyUrl,
        snapToken: config.snapToken,
        csrfToken: config.csrfToken,
        showDetails: false,
        pollTimer: null,

        get stepLevel() {
            if (this.orderStatus === 'completed') return 4;
            if (this.orderStatus === 'ready') return 3;
            if (this.orderStatus === 'cooking') return 2;
            return 1;
        },

        init() {
            this.pollTimer = setInterval(() => this.pollStatus(), 5000);
        },

        async pollStatus() {
            try {
                const res = await fetch(this.statusUrl, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();
                this.orderStatus = data.order_status;
                this.paymentStatus = data.payment_status;
            } catch (e) {}
        },

        reopenSnap() {
            if (this.snapToken && window.snap) {
                window.snap.pay(this.snapToken, {
                    onSuccess: () => this.checkOrSimulatePayment(),
                    onPending: () => this.pollStatus(),
                });
            }
        },

        async checkOrSimulatePayment() {
            const res = await fetch(this.verifyUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': this.csrfToken
                },
                body: JSON.stringify({ simulate: !this.snapToken })
            });
            if (res.ok) {
                const data = await res.json();
                this.paymentStatus = data.payment_status;
                this.orderStatus = data.order_status;
            }
        }
    };
}
</script>
@endsection
