@extends('layouts.customer')

@section('title', 'Status Pesanan ' . $order->order_number . ' — RestoHub')

@section('content')
@if ($midtransConfigured && $midtransClientKey && $order->snap_token)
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
        csrfToken: @js(csrf_token()),
    })"
    x-init="init()"
    class="flex-1 flex flex-col"
>
    {{-- Header --}}
    <header class="bg-white border-b border-stone-200 px-4 py-3.5 sticky top-0 z-20 flex items-center justify-between">
        <div>
            <p class="text-[11px] font-semibold text-stone-500">Pelacakan Pesanan</p>
            <h1 class="text-base font-extrabold text-stone-900 tabular-nums">{{ $order->order_number }}</h1>
        </div>
        <span class="px-3 py-1 rounded-full bg-orange-50 border border-orange-200 text-xs font-extrabold text-orange-800">
            {{ $order->order_type === 'dine_in' ? 'Meja ' . ($order->table?->table_number ?? '-') : 'Takeaway' }}
        </span>
    </header>

    <div class="p-4 space-y-4">
        {{-- Status Hero Card --}}
        <section class="bg-stone-900 text-white rounded-3xl p-5 shadow-lg space-y-3">
            <div class="flex items-center justify-between">
                <span class="px-2.5 py-1 rounded-full text-[11px] font-extrabold"
                      :class="paymentStatus === 'paid' ? 'bg-emerald-500/20 text-emerald-300' : 'bg-amber-500/20 text-amber-300'"
                      x-text="paymentStatus === 'paid' ? 'Pembayaran Lunas' : (paymentMethod === 'cash' ? 'Bayar di Kasir' : 'Menunggu QRIS')"></span>
                <span class="text-xs text-stone-400 tabular-nums">{{ $order->created_at->format('H:i') }} WIB</span>
            </div>

            <div>
                <h2 class="text-xl font-extrabold tracking-tight" x-text="heroTitle"></h2>
                <p class="text-xs text-stone-300 mt-1" x-text="heroSubtitle"></p>
            </div>
        </section>

        {{-- Unpaid QRIS Interactive Prompt --}}
        <template x-if="paymentMethod === 'midtrans' && paymentStatus === 'unpaid'">
            <div class="bg-white rounded-3xl border border-orange-200 p-5 text-center space-y-3 shadow-xs">
                <h3 class="text-sm font-extrabold text-stone-900">Selesaikan Pembayaran QRIS</h3>
                @if ($simulationQrisSvg)
                    <div class="flex justify-center">
                        <div class="p-3 bg-[#FAF9F6] rounded-2xl border border-stone-200 inline-block">
                            {!! $simulationQrisSvg !!}
                        </div>
                    </div>
                @endif
                <div class="flex flex-col sm:flex-row gap-2 justify-center">
                    <template x-if="snapToken && window.snap">
                        <button type="button" @click="reopenSnap()" class="px-4 py-2.5 rounded-2xl bg-[#EA580C] text-white text-xs font-bold cursor-pointer">
                            Buka Pop-up Midtrans
                        </button>
                    </template>
                    <button type="button" @click="checkOrSimulatePayment()" class="px-4 py-2.5 rounded-2xl bg-emerald-600 text-white text-xs font-bold cursor-pointer">
                        <span x-text="snapToken ? 'Cek Status Pembayaran' : 'Simulasikan QRIS Lunas'"></span>
                    </button>
                </div>
            </div>
        </template>

        {{-- 4-Step Kitchen Progress Stepper --}}
        <section class="bg-white rounded-3xl border border-stone-200 p-5 shadow-xs space-y-4">
            <h3 class="text-xs font-extrabold uppercase tracking-wider text-stone-500">Progres Dapur</h3>

            <div class="space-y-4">
                <template x-for="step in steps" :key="step.level">
                    <div class="flex items-start gap-3">
                        <div
                            class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-extrabold shrink-0 transition"
                            :class="stepLevel >= step.level ? 'bg-[#EA580C] text-white' : 'bg-stone-100 text-stone-400'"
                            x-text="stepLevel > step.level ? '✓' : step.level"
                        ></div>
                        <div class="pt-0.5">
                            <p class="text-sm font-extrabold" :class="stepLevel >= step.level ? 'text-stone-900' : 'text-stone-400'" x-text="step.title"></p>
                            <p class="text-xs text-stone-500" x-text="step.desc"></p>
                        </div>
                    </div>
                </template>
            </div>
        </section>

        {{-- Order Receipt Breakdown --}}
        <section class="bg-white rounded-3xl border border-stone-200 p-5 shadow-xs space-y-3">
            <button type="button" @click="showDetails = !showDetails" class="w-full flex items-center justify-between text-xs font-extrabold text-stone-900 cursor-pointer">
                <span>Rincian Pesanan ({{ $order->items->count() }} menu)</span>
                <span class="text-[#EA580C] tabular-nums">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span>
            </button>

            <div x-show="showDetails" x-cloak class="pt-3 border-t border-stone-100 space-y-2.5 text-xs">
                @foreach ($order->items as $item)
                    <div class="flex justify-between gap-2">
                        <div>
                            <p class="font-bold text-stone-900">{{ $item->quantity }}x {{ $item->menu?->name }}</p>
                            @if ($item->modifiers->isNotEmpty())
                                <p class="text-[11px] text-stone-500">{{ $item->modifiers->pluck('modifier_name')->join(', ') }}</p>
                            @endif
                        </div>
                        <span class="font-semibold text-stone-900 tabular-nums">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                    </div>
                @endforeach

                <div class="pt-2 border-t border-stone-100 space-y-1 text-stone-500">
                    <div class="flex justify-between">
                        <span>Subtotal</span>
                        <span class="tabular-nums">Rp {{ number_format($order->subtotal, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span>PB1 (10%)</span>
                        <span class="tabular-nums">Rp {{ number_format($order->tax_amount, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
        </section>

        @if ($order->table)
            <a
                href="{{ route('customer.catalog', ['token' => $order->table->qr_token]) }}"
                class="w-full py-3.5 rounded-2xl border border-stone-300 bg-white hover:bg-stone-50 text-stone-900 text-sm font-extrabold flex items-center justify-center gap-2 transition shadow-xs"
            >
                + Pesan Tambahan Menu
            </a>
        @endif
    </div>

    {{-- Bottom Navigation Bar --}}
    <nav class="fixed bottom-0 left-0 right-0 z-20 bg-white border-t border-stone-200">
        <div class="max-w-md md:max-w-3xl mx-auto grid grid-cols-3 h-14 text-[11px]">
            <a href="{{ $order->table ? route('customer.catalog', ['token' => $order->table->qr_token]) : url('/order') }}" class="flex flex-col items-center justify-center text-stone-500 hover:text-stone-900">
                <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25"/>
                </svg>
                Buku Menu
            </a>
            <a href="{{ route('customer.summary') }}" class="flex flex-col items-center justify-center text-stone-500 hover:text-stone-900">
                <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007Z"/>
                </svg>
                Keranjang
            </a>
            <a href="{{ route('customer.tracking', $order) }}" class="flex flex-col items-center justify-center text-[#EA580C] font-bold">
                <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
                </svg>
                Status Order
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
        steps: [
            { level: 1, title: 'Pesanan Diterima', desc: 'Pesanan Anda sudah masuk ke antrean restoran.' },
            { level: 2, title: 'Sedang Dimasak', desc: 'Tim dapur sedang menyiapkan hidangan Anda.' },
            { level: 3, title: 'Siap Disajikan', desc: 'Hidangan selesai dan sedang diantar ke meja.' },
            { level: 4, title: 'Selesai', desc: 'Pesanan telah diterima. Selamat menikmati!' },
        ],

        get stepLevel() {
            if (this.orderStatus === 'completed') return 4;
            if (this.orderStatus === 'ready') return 3;
            if (this.orderStatus === 'cooking') return 2;
            return 1;
        },

        get heroTitle() {
            return {
                1: 'Pesanan Masuk ke Antrean',
                2: 'Dapur Sedang Memasak',
                3: 'Pesanan Siap Disajikan!',
                4: 'Selamat Menikmati Hidangan',
            }[this.stepLevel];
        },

        get heroSubtitle() {
            if (this.paymentMethod === 'cash' && this.paymentStatus === 'unpaid') {
                return 'Silakan lakukan pembayaran di konter kasir sambil menunggu hidangan disiapkan.';
            }
            return 'Status pesanan akan diperbarui otomatis setiap 5 detik.';
        },

        init() {
            setInterval(() => this.pollStatus(), 5000);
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
