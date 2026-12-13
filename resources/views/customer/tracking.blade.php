@extends('layouts.customer')

@section('title', 'Status Pesanan ' . $order->order_number . ' — RestoHub')

@section('content')
@if ($midtransConfigured && $midtransClientKey && ($hasSnapToken ?? $order->snap_token))
    <script src="{{ $snapJsUrl }}" data-client-key="{{ $midtransClientKey }}"></script>
@endif

<div
    x-data="trackingPage({
        tableToken: @js($order->table?->qr_token),
    })"
    x-init="init()"
    class="flex-1 flex flex-col"
>
    {{-- Header --}}
    <header class="bg-white/95 backdrop-blur-md border-b border-stone-200 px-4 py-3.5 sticky top-0 z-20 flex items-center justify-between">
        <div>
            <p class="text-[11px] font-semibold text-stone-500">Pelacakan Pesanan</p>
            <h1 class="text-base font-extrabold text-stone-900 tabular-nums">
                @if (($orders->count() ?? 1) > 1)
                    {{ $orders->count() }} Pesanan Aktif
                @else
                    {{ $order->order_number }}
                @endif
            </h1>
        </div>
        <span class="px-3 py-1 rounded-full bg-orange-50 border border-orange-200 text-xs font-extrabold text-orange-800 tabular-nums">
            {{ $order->service_label }}
        </span>
    </header>

    <div class="p-4 space-y-5">
        @if (($orders->count() ?? 1) > 1)
            <div class="bg-white rounded-2xl border border-stone-200 px-4 py-3 flex items-center justify-between shadow-xs">
                <div>
                    <p class="text-[11px] font-semibold text-stone-500">Total Tagihan Gabungan ({{ $orders->count() }} Pesanan)</p>
                    <p class="text-xs text-stone-600 mt-0.5">Pesanan tambahan ditampilkan berurutan di bawah.</p>
                </div>
                <p class="text-base font-extrabold text-[#EA580C] tabular-nums shrink-0">
                    Rp {{ number_format($orders->sum('total_amount'), 0, ',', '.') }}
                </p>
            </div>
        @endif

        @foreach ($orders as $index => $ord)
            @php
                $isMulti = ($orders->count() ?? 1) > 1;
                $orderBadgeLabel = $index === 0 ? 'Pesanan Utama' : 'Pesanan Tambahan #' . $index;
                $simSvg = $simulationQrisSvgs[$ord->id] ?? null;
            @endphp

            <div
                x-data="orderTrackingCard({
                    orderNumber: @js($ord->order_number),
                    initialOrderStatus: @js($ord->order_status),
                    initialPaymentStatus: @js($ord->payment_status),
                    paymentMethod: @js($ord->payment_method),
                    statusUrl: @js(route('customer.tracking.status', $ord)),
                    verifyUrl: @js(route('orders.verify-payment', $ord)),
                    snapToken: @js($ord->snap_token),
                    csrfToken: @js(csrf_token()),
                })"
                x-init="init()"
                class="space-y-4 {{ $index > 0 ? 'pt-5 border-t-2 border-dashed border-stone-200' : '' }}"
            >
                @if ($isMulti)
                    <div class="flex items-center justify-between px-1">
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-extrabold {{ $index === 0 ? 'bg-stone-900 text-white' : 'bg-orange-100 text-orange-800' }}">
                                {{ $orderBadgeLabel }}
                            </span>
                            <span class="text-xs font-extrabold text-stone-900 tabular-nums">{{ $ord->order_number }}</span>
                        </div>
                        <span class="text-[11px] font-semibold text-stone-500 tabular-nums">{{ $ord->created_at->format('H:i') }} WIB</span>
                    </div>
                @endif

                {{-- Status Hero Card --}}
                <section class="bg-stone-900 text-white rounded-3xl p-5 shadow-lg space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-extrabold transition-colors duration-200"
                              :class="paymentStatus === 'paid' ? 'bg-emerald-500/20 text-emerald-300' : 'bg-amber-500/20 text-amber-300'"
                              x-text="paymentStatus === 'paid' ? 'Pembayaran Lunas' : (paymentMethod === 'cash' ? 'Bayar di Kasir' : 'Menunggu QRIS')"></span>
                        <div class="flex items-center gap-2 text-xs text-stone-400 tabular-nums">
                            <span x-show="isPolling" x-cloak class="w-2 h-2 rounded-full bg-orange-400 animate-ping"></span>
                            <span>{{ $ord->created_at->format('H:i') }} WIB</span>
                        </div>
                    </div>

                    <div>
                        <h2 class="text-xl font-extrabold tracking-tight" x-text="heroTitle"></h2>
                        <p class="text-xs text-stone-300 mt-1" x-text="heroSubtitle"></p>
                    </div>
                </section>

                {{-- Unpaid QRIS Interactive Prompt --}}
                <template x-if="paymentMethod === 'midtrans' && paymentStatus === 'unpaid'">
                    <div class="bg-white rounded-3xl border border-orange-200 p-5 text-center space-y-3 shadow-xs">
                        <h3 class="text-sm font-extrabold text-stone-900">Selesaikan Pembayaran QRIS ({{ $ord->order_number }})</h3>
                        @if ($simSvg)
                            <div class="flex justify-center">
                                <div class="p-3 bg-[#FAF9F6] rounded-2xl border border-stone-200 inline-block">
                                    {!! $simSvg !!}
                                </div>
                            </div>
                        @endif
                        <div class="flex flex-col sm:flex-row gap-2 justify-center">
                            <template x-if="snapToken && window.snap">
                                <button type="button" @click="reopenSnap()" class="px-4 py-2.5 rounded-2xl bg-[#EA580C] text-white text-xs font-bold transition active:scale-95 cursor-pointer">
                                    Buka Pop-up Midtrans
                                </button>
                            </template>
                            <button type="button" @click="checkOrSimulatePayment()" class="px-4 py-2.5 rounded-2xl bg-emerald-600 text-white text-xs font-bold transition active:scale-95 cursor-pointer">
                                <span x-text="snapToken ? 'Cek Status Pembayaran' : 'Simulasikan QRIS Lunas'"></span>
                            </button>
                        </div>
                    </div>
                </template>

                {{-- Pending Cashier Confirmation Card (No Kitchen Progress Yet) --}}
                <section
                    x-show="orderStatus === 'pending'"
                    x-transition:enter="transition rh-spring duration-200 rh-gpu"
                    x-transition:enter-start="opacity-0 translate-y-2"
                    x-transition:enter-end="opacity-100 translate-y-0"
                    class="bg-white rounded-3xl border border-amber-200 p-5 shadow-xs space-y-4"
                >
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-2xl bg-amber-50 border border-amber-200 text-amber-700 flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-sm font-extrabold text-stone-900">Menunggu Konfirmasi Kasir</h3>
                                <p class="text-xs text-stone-500 mt-0.5">Pesanan belum dikirim ke dapur.</p>
                            </div>
                        </div>
                        <span class="px-2.5 py-1 rounded-full bg-amber-100 text-amber-800 text-[11px] font-bold shrink-0">Menunggu</span>
                    </div>

                    <div class="p-4 rounded-2xl bg-[#FAF9F6] border border-stone-200 flex items-center justify-between gap-3">
                        <div>
                            <p class="text-[11px] font-semibold text-stone-500">Nomor Pesanan Anda</p>
                            <p class="text-lg font-extrabold text-stone-900 tabular-nums mt-0.5">{{ $ord->order_number }}</p>
                        </div>
                        <div class="text-right">
                            <p class="text-[11px] font-semibold text-stone-500">Total Tagihan</p>
                            <p class="text-base font-extrabold text-[#EA580C] tabular-nums mt-0.5">Rp {{ number_format($ord->total_amount, 0, ',', '.') }}</p>
                        </div>
                    </div>

                    <p class="text-xs text-stone-600 leading-relaxed">
                        <span x-show="paymentMethod === 'cash'">Tunjukkan nomor pesanan di atas ke konter kasir untuk menyelesaikan pembayaran. </span>
                        <span x-show="paymentMethod === 'midtrans'">Selesaikan pembayaran QRIS di atas terlebih dahulu. </span>
                        Progres masak dapur akan otomatis muncul di halaman ini setelah kasir mengkonfirmasi pesanan Anda.
                    </p>
                </section>

                {{-- Cancelled Order Notice --}}
                <section
                    x-show="orderStatus === 'cancelled'"
                    x-cloak
                    class="bg-white rounded-3xl border border-rose-200 p-5 shadow-xs space-y-2"
                >
                    <h3 class="text-sm font-extrabold text-rose-700">Pesanan Dibatalkan</h3>
                    <p class="text-xs text-stone-600">Pesanan ini telah dibatalkan. Silakan buat pesanan baru dari buku menu jika diperlukan.</p>
                </section>

                {{-- Smooth 4-Step Kitchen Progress Stepper (Only After Cashier / Payment Confirmation) --}}
                <section
                    x-show="isKitchenActive"
                    x-cloak
                    x-transition:enter="transition rh-spring duration-250 rh-gpu"
                    x-transition:enter-start="opacity-0 translate-y-2"
                    x-transition:enter-end="opacity-100 translate-y-0"
                    class="bg-white rounded-3xl border border-stone-200 p-5 shadow-xs space-y-4"
                >
                    <div class="flex items-center justify-between">
                        <h3 class="text-xs font-extrabold uppercase tracking-wider text-stone-500">Progres Dapur • {{ $ord->order_number }}</h3>
                        <span class="text-[11px] font-bold text-[#EA580C] tabular-nums" x-text="'Tahap ' + stepLevel + ' / 4'"></span>
                    </div>

                    <div class="space-y-4">
                        <template x-for="step in steps" :key="step.level">
                            <div class="flex items-start gap-3">
                                <div
                                    class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-extrabold shrink-0 transition duration-300 rh-spring"
                                    :class="stepLevel >= step.level ? 'bg-[#EA580C] text-white shadow-xs scale-100' : 'bg-stone-100 text-stone-400 scale-95'"
                                    x-text="stepLevel > step.level ? '✓' : step.level"
                                ></div>
                                <div class="pt-0.5">
                                    <p class="text-sm font-extrabold transition-colors duration-200" :class="stepLevel >= step.level ? 'text-stone-900' : 'text-stone-400'" x-text="step.title"></p>
                                    <p class="text-xs text-stone-500" x-text="step.desc"></p>
                                </div>
                            </div>
                        </template>
                    </div>
                </section>

                {{-- Expandable Order Receipt Breakdown --}}
                <section class="bg-white rounded-3xl border border-stone-200 p-5 shadow-xs space-y-3">
                    <button type="button" @click="showDetails = !showDetails" class="w-full flex items-center justify-between text-xs font-extrabold text-stone-900 cursor-pointer">
                        <span>Rincian Pesanan {{ $ord->order_number }} ({{ $ord->items->count() }} menu)</span>
                        <span class="text-[#EA580C] tabular-nums">Rp {{ number_format($ord->total_amount, 0, ',', '.') }}</span>
                    </button>

                    <div
                        x-show="showDetails"
                        x-cloak
                        x-transition:enter="transition rh-spring duration-200 rh-gpu"
                        x-transition:enter-start="opacity-0 -translate-y-1.5"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        class="pt-3 border-t border-stone-100 space-y-2.5 text-xs"
                    >
                        @foreach ($ord->items as $item)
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
                                <span class="tabular-nums">Rp {{ number_format($ord->subtotal, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span>PB1 (10%)</span>
                                <span class="tabular-nums">Rp {{ number_format($ord->tax_amount, 0, ',', '.') }}</span>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        @endforeach

        @if ($order->table && ! ($receiptOnly ?? false))
            <a
                href="{{ route('customer.catalog', ['token' => $order->table->qr_token]) }}"
                data-rh-nav
                class="w-full py-3.5 rounded-2xl border border-stone-300 bg-white hover:bg-stone-50 text-stone-900 text-sm font-extrabold flex items-center justify-center gap-2 transition active:scale-[0.98] shadow-xs"
            >
                + Pesan Tambahan Menu
            </a>
        @endif
    </div>

    @if (! ($receiptOnly ?? false))
        {{-- Symmetrical 3-Column Bottom Navigation --}}
        @include('customer.partials.bottom-nav', [
            'active' => 'tracking',
            'catalogUrl' => $order->table ? route('customer.catalog', ['token' => $order->table->qr_token]) : url('/order'),
            'summaryUrl' => route('customer.summary'),
            'trackingUrl' => route('customer.tracking', $order),
            'alpineCartQty' => 'cartCount',
        ])
    @endif
</div>

<script>
function trackingPage(config) {
    return {
        tableToken: config.tableToken,
        cartCount: 0,
        init() {
            if (this.tableToken) {
                try {
                    const raw = localStorage.getItem('restohub_cart_' + this.tableToken);
                    const parsed = raw ? JSON.parse(raw) : [];
                    this.cartCount = parsed.reduce((sum, item) => sum + (item.quantity || 0), 0);
                } catch (e) {}
            }
        }
    };
}

function orderTrackingCard(config) {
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
        isPolling: false,
        steps: [
            { level: 1, title: 'Pesanan Diterima', desc: 'Pesanan Anda sudah masuk ke antrean restoran.' },
            { level: 2, title: 'Sedang Dimasak', desc: 'Tim dapur sedang menyiapkan hidangan Anda.' },
            { level: 3, title: 'Siap Disajikan', desc: 'Hidangan selesai dan sedang diantar ke meja.' },
            { level: 4, title: 'Selesai', desc: 'Pesanan telah diterima. Selamat menikmati!' },
        ],

        get isKitchenActive() {
            return ['received', 'cooking', 'ready', 'completed'].includes(this.orderStatus);
        },

        get stepLevel() {
            if (this.orderStatus === 'completed') return 4;
            if (this.orderStatus === 'ready') return 3;
            if (this.orderStatus === 'cooking') return 2;
            if (this.orderStatus === 'received') return 1;
            return 0;
        },

        get heroTitle() {
            if (this.orderStatus === 'pending') {
                return this.paymentMethod === 'cash'
                    ? 'Menunggu Pembayaran di Kasir'
                    : 'Menunggu Pembayaran QRIS';
            }
            if (this.orderStatus === 'cancelled') {
                return 'Pesanan Dibatalkan';
            }
            return {
                1: 'Diteruskan ke Dapur',
                2: 'Dapur Sedang Memasak',
                3: 'Pesanan Siap Disajikan!',
                4: 'Selamat Menikmati Hidangan',
            }[this.stepLevel] || 'Pesanan Diproses';
        },

        get heroSubtitle() {
            if (this.orderStatus === 'pending') {
                return this.paymentMethod === 'cash'
                    ? 'Silakan selesaikan pembayaran di konter kasir. Dapur akan mulai menyiapkan pesanan setelah kasir mengkonfirmasi.'
                    : 'Selesaikan pembayaran QRIS terlebih dahulu agar pesanan otomatis masuk ke dapur.';
            }
            if (this.orderStatus === 'cancelled') {
                return 'Pesanan ini telah dibatalkan oleh restoran.';
            }
            return 'Status pesanan diperbarui secara berkala langsung dari dapur.';
        },

        init() {
            setInterval(() => this.pollStatus(), 5000);
        },

        async pollStatus() {
            this.isPolling = true;
            try {
                if (this.paymentMethod === 'midtrans' && this.paymentStatus === 'unpaid' && this.snapToken) {
                    await this.checkOrSimulatePayment();
                    return;
                }
                const res = await fetch(this.statusUrl, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();
                this.orderStatus = data.order_status;
                this.paymentStatus = data.payment_status;
            } catch (e) {
            } finally {
                this.isPolling = false;
            }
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
