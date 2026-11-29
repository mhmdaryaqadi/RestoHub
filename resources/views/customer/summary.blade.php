@extends('layouts.customer')

@section('title', 'Ringkasan Pesanan Meja ' . $table->table_number . ' — RestoHub')

@section('content')
@if ($midtransConfigured && $midtransClientKey)
    <script src="{{ $snapJsUrl }}" data-client-key="{{ $midtransClientKey }}"></script>
@endif

<div
    x-data="summaryApp({
        tableToken: @js($table->qr_token),
        tableNumber: @js($table->table_number),
        storeUrl: @js(route('orders.store')),
        csrfToken: @js(csrf_token()),
    })"
    x-init="init()"
    class="flex-1 flex flex-col"
>
    {{-- Header --}}
    <header class="bg-white/95 backdrop-blur-md border-b border-stone-200 px-4 py-3.5 sticky top-0 z-20 flex items-center justify-between gap-3">
        <a href="{{ route('customer.catalog', ['token' => $table->qr_token]) }}" data-rh-nav class="inline-flex items-center gap-1.5 text-xs font-bold text-stone-700 hover:text-stone-900 transition active:scale-95">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/>
            </svg>
            Kembali ke Menu
        </a>
        <div class="px-3 py-1 rounded-full bg-orange-50 border border-orange-200 text-xs font-extrabold text-orange-800 tabular-nums">
            Meja {{ $table->table_number }}
        </div>
    </header>

    <div class="p-4 space-y-4">
        <h1 class="text-xl font-extrabold text-stone-900 tracking-tight">Ringkasan Pesanan</h1>

        {{-- Initial Pre-Hydration Skeleton --}}
        <div x-show="!hydrated" class="space-y-4">
            <div class="bg-white rounded-3xl border border-stone-200 p-4 space-y-2">
                <div class="w-28 h-3 rounded rh-skeleton"></div>
                <div class="w-full h-10 rounded-2xl rh-skeleton"></div>
            </div>
            <div class="bg-white rounded-3xl border border-stone-200 p-4 space-y-3">
                <div class="flex gap-3">
                    <div class="w-14 h-14 rounded-2xl rh-skeleton shrink-0"></div>
                    <div class="flex-1 space-y-2">
                        <div class="w-1/2 h-4 rounded rh-skeleton"></div>
                        <div class="w-3/4 h-3 rounded rh-skeleton"></div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Empty Cart State --}}
        <template x-if="hydrated && cart.length === 0">
            <div
                x-transition:enter="transition rh-spring duration-200 rh-gpu"
                x-transition:enter-start="opacity-0 translate-y-2"
                x-transition:enter-end="opacity-100 translate-y-0"
                class="bg-white rounded-3xl border border-stone-200 p-8 text-center space-y-3 shadow-xs"
            >
                <div class="w-14 h-14 mx-auto rounded-2xl bg-orange-50 text-[#EA580C] flex items-center justify-center">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007Z"/>
                    </svg>
                </div>
                <h2 class="text-base font-extrabold text-stone-900">Keranjang Anda masih kosong</h2>
                <p class="text-xs text-stone-500">Pilih hidangan dari buku menu terlebih dahulu untuk melanjutkan pemesanan.</p>
                <a href="{{ route('customer.catalog', ['token' => $table->qr_token]) }}" data-rh-nav class="inline-block px-5 py-2.5 rounded-2xl bg-[#EA580C] text-white text-xs font-bold hover:bg-orange-700 transition active:scale-95">
                    Buka Buku Menu
                </a>
            </div>
        </template>

        <template x-if="hydrated && cart.length > 0">
            <div
                x-transition:enter="transition rh-spring duration-200 rh-gpu"
                x-transition:enter-start="opacity-0 translate-y-2"
                x-transition:enter-end="opacity-100 translate-y-0"
                class="space-y-4"
            >
                {{-- Customer Name Input --}}
                <div class="bg-white rounded-3xl border border-stone-200 p-4 space-y-2 shadow-xs">
                    <label class="block text-xs font-extrabold text-stone-800">Nama Pemesan</label>
                    <input
                        type="text"
                        x-model="customerName"
                        @change="localStorage.setItem(storageNameKey, customerName)"
                        class="w-full rounded-2xl border border-stone-200 px-3.5 py-2.5 text-sm font-semibold focus:outline-none focus:border-orange-500 transition"
                        placeholder="Masukkan nama Anda"
                    >
                </div>

                {{-- Cart Items --}}
                <div class="bg-white rounded-3xl border border-stone-200 divide-y divide-stone-100 shadow-xs overflow-hidden">
                    <template x-for="(item, idx) in cart" :key="idx">
                        <div class="p-4 space-y-2.5">
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex items-start gap-3 min-w-0">
                                    <template x-if="item.image_url">
                                        <div x-data="{ loaded: false }" class="w-14 h-14 rounded-2xl overflow-hidden shrink-0 rh-skeleton">
                                            <img
                                                :src="item.image_url"
                                                :alt="item.name"
                                                x-init="if ($el.complete && $el.naturalWidth > 0) loaded = true"
                                                x-on:load="loaded = true"
                                                x-on:error="loaded = true"
                                                :class="loaded ? 'opacity-100' : 'opacity-0'"
                                                class="w-full h-full object-cover transition-opacity duration-250"
                                            >
                                        </div>
                                    </template>
                                    <div class="min-w-0">
                                        <h3 class="text-sm font-extrabold text-stone-900" x-text="item.name"></h3>
                                        <template x-if="item.options && item.options.length > 0">
                                            <p class="text-xs text-stone-500 mt-0.5" x-text="item.options.map(o => o.name).join(', ')"></p>
                                        </template>
                                    </div>
                                </div>
                                <span class="text-sm font-extrabold text-stone-900 tabular-nums shrink-0" x-text="formatRupiah(item.subtotal)"></span>
                            </div>

                            {{-- Kitchen Note Pill & Editor --}}
                            <template x-if="item.kitchen_notes && editingNoteIdx !== idx">
                                <div class="px-3 py-1.5 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900 font-medium">
                                    Catatan: <span x-text="item.kitchen_notes"></span>
                                </div>
                            </template>

                            <template x-if="editingNoteIdx === idx">
                                <div class="flex items-center gap-2">
                                    <input type="text" x-model="editingNoteText" class="flex-1 rounded-xl border border-stone-200 px-3 py-1.5 text-xs focus:outline-none focus:border-orange-500" placeholder="Catatan dapur...">
                                    <button type="button" @click="saveItemNote(idx)" class="px-3 py-1.5 rounded-xl bg-stone-900 text-white text-xs font-bold transition active:scale-95 cursor-pointer">Simpan</button>
                                </div>
                            </template>

                            <div class="flex items-center justify-between pt-1">
                                <button type="button" @click="startEditNote(idx)" class="text-xs font-bold text-[#EA580C] hover:underline cursor-pointer">
                                    <span x-text="item.kitchen_notes ? 'Ubah Catatan' : '+ Catatan Dapur'"></span>
                                </button>
                                <div class="inline-flex items-center gap-2 bg-stone-100 rounded-xl p-0.5">
                                    <button type="button" @click="updateQty(idx, -1)" class="w-7 h-7 rounded-lg bg-white text-stone-800 font-bold text-xs shadow-2xs transition active:scale-90 cursor-pointer">-</button>
                                    <span class="w-5 text-center text-xs font-extrabold tabular-nums" x-text="item.quantity"></span>
                                    <button type="button" @click="updateQty(idx, 1)" class="w-7 h-7 rounded-lg bg-white text-stone-800 font-bold text-xs shadow-2xs transition active:scale-90 cursor-pointer">+</button>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- Payment Method Selection --}}
                <div class="bg-white rounded-3xl border border-stone-200 p-4 space-y-3 shadow-xs">
                    <h2 class="text-xs font-extrabold uppercase tracking-wider text-stone-500">Pilih Metode Pembayaran</h2>

                    <label class="flex items-start gap-3 p-3.5 rounded-2xl border cursor-pointer transition duration-150"
                           :class="paymentMethod === 'midtrans' ? 'border-[#EA580C] bg-orange-50/70' : 'border-stone-200 hover:bg-stone-50'">
                        <input type="radio" name="payment_method" value="midtrans" x-model="paymentMethod" class="mt-0.5 accent-[#EA580C]">
                        <div class="flex-1">
                            <div class="flex items-center justify-between">
                                <span class="text-sm font-extrabold text-stone-900">QRIS / E-Wallet Instan</span>
                                <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-extrabold">Otomatis</span>
                            </div>
                            <p class="text-xs text-stone-500 mt-0.5">Bayar langsung via QRIS, GoPay, OVO, atau Virtual Account.</p>
                        </div>
                    </label>

                    <label class="flex items-start gap-3 p-3.5 rounded-2xl border cursor-pointer transition duration-150"
                           :class="paymentMethod === 'cash' ? 'border-[#EA580C] bg-orange-50/70' : 'border-stone-200 hover:bg-stone-50'">
                        <input type="radio" name="payment_method" value="cash" x-model="paymentMethod" class="mt-0.5 accent-[#EA580C]">
                        <div class="flex-1">
                            <span class="text-sm font-extrabold text-stone-900">Bayar di Kasir (Tunai / EDC)</span>
                            <p class="text-xs text-stone-500 mt-0.5">Tagihan tercatat untuk Meja {{ $table->table_number }} dan dibayar di kasir.</p>
                        </div>
                    </label>
                </div>

                {{-- Price Breakdown --}}
                <div class="bg-white rounded-3xl border border-stone-200 p-4 space-y-2 text-xs shadow-xs">
                    <div class="flex justify-between text-stone-500">
                        <span>Subtotal (<span class="tabular-nums" x-text="totalPortions"></span> item)</span>
                        <span class="font-bold text-stone-900 tabular-nums" x-text="formatRupiah(subtotal)"></span>
                    </div>
                    <div class="flex justify-between text-stone-500">
                        <span>Pajak Restoran (PB1 10%)</span>
                        <span class="font-bold text-stone-900 tabular-nums" x-text="formatRupiah(taxAmount)"></span>
                    </div>
                    <div class="flex justify-between text-base font-extrabold text-stone-900 pt-2 border-t border-stone-100">
                        <span>Total Bayar</span>
                        <span class="text-[#EA580C] tabular-nums" x-text="formatRupiah(totalAmount)"></span>
                    </div>
                </div>

                <p x-show="submitError" x-text="submitError" class="text-xs font-bold text-rose-600 text-center"></p>

                <button
                    type="button"
                    @click="submitOrder()"
                    :disabled="submitting"
                    class="w-full py-4 rounded-2xl bg-[#EA580C] hover:bg-orange-700 text-white text-sm font-extrabold shadow-lg shadow-orange-600/20 transition duration-150 active:scale-[0.98] disabled:opacity-50 cursor-pointer"
                >
                    <span x-show="!submitting" x-text="paymentMethod === 'midtrans' ? 'Lanjut Bayar Sekarang' : 'Kirim Pesanan ke Dapur'"></span>
                    <span x-show="submitting">Mengirim Pesanan...</span>
                </button>
            </div>
        </template>
    </div>

    {{-- Dual-Mode QRIS Simulation Modal --}}
    <div
        x-show="simModalOpen"
        x-cloak
        x-transition:enter="transition ease-out duration-200 rh-gpu"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150 rh-gpu"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/60 backdrop-blur-[2px] p-4"
    >
        <div
            x-show="simModalOpen"
            x-transition:enter="transition rh-spring duration-250 rh-gpu"
            x-transition:enter-start="opacity-0 scale-95 translate-y-3"
            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
            class="bg-white rounded-3xl max-w-sm w-full p-6 text-center space-y-4 shadow-2xl"
        >
            <span class="inline-block px-3 py-1 rounded-full bg-orange-100 text-orange-800 text-[11px] font-extrabold">
                Mode Demo QRIS
            </span>
            <h3 class="text-lg font-extrabold text-stone-900">Pindai QRIS Pembayaran</h3>
            <p class="text-xs text-stone-500">Order <span class="font-bold text-stone-900" x-text="simOrderNumber"></span></p>
            <p class="text-xl font-extrabold text-[#EA580C] tabular-nums" x-text="formatRupiah(simTotalAmount)"></p>

            <div class="flex justify-center">
                <div class="p-3 bg-[#FAF9F6] rounded-2xl border border-stone-200 inline-block" x-html="simQrisSvg"></div>
            </div>

            <button
                type="button"
                @click="confirmSimulatedPayment()"
                :disabled="verifyingSim"
                class="w-full py-3.5 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-extrabold transition active:scale-[0.98] cursor-pointer"
            >
                <span x-show="!verifyingSim">Konfirmasi Pembayaran Lunas</span>
                <span x-show="verifyingSim">Memverifikasi...</span>
            </button>
        </div>
    </div>

    {{-- Symmetrical 3-Column Bottom Navigation --}}
    @include('customer.partials.bottom-nav', [
        'active' => 'summary',
        'catalogUrl' => route('customer.catalog', ['token' => $table->qr_token]),
        'summaryUrl' => route('customer.summary'),
        'trackingUrl' => session('last_order_number') ? route('customer.tracking', ['order' => session('last_order_number')]) : route('customer.summary'),
        'alpineCartQty' => 'totalPortions',
    ])
</div>

<script>
function summaryApp(config) {
    return {
        hydrated: false,
        tableToken: config.tableToken,
        tableNumber: config.tableNumber,
        storeUrl: config.storeUrl,
        csrfToken: config.csrfToken,

        customerName: '',
        cart: [],
        paymentMethod: 'midtrans',

        editingNoteIdx: null,
        editingNoteText: '',

        submitting: false,
        submitError: '',

        simModalOpen: false,
        simOrderNumber: '',
        simTotalAmount: 0,
        simQrisSvg: '',
        simVerifyUrl: '',
        simRedirectUrl: '',
        verifyingSim: false,

        get storageCartKey() {
            return 'restohub_cart_' + this.tableToken;
        },

        get storageNameKey() {
            return 'restohub_customer_' + this.tableToken;
        },

        init() {
            this.customerName = localStorage.getItem(this.storageNameKey) || ('Tamu Meja ' + this.tableNumber);
            try {
                const raw = localStorage.getItem(this.storageCartKey);
                this.cart = raw ? JSON.parse(raw) : [];
            } catch (e) {
                this.cart = [];
            }
            this.hydrated = true;
        },

        saveCart() {
            localStorage.setItem(this.storageCartKey, JSON.stringify(this.cart));
        },

        get totalPortions() {
            return this.cart.reduce((sum, item) => sum + item.quantity, 0);
        },

        get subtotal() {
            return this.cart.reduce((sum, item) => sum + item.subtotal, 0);
        },

        get taxAmount() {
            return Math.round(this.subtotal * 0.10);
        },

        get totalAmount() {
            return this.subtotal + this.taxAmount;
        },

        updateQty(idx, delta) {
            const next = this.cart[idx].quantity + delta;
            if (next <= 0) {
                this.cart.splice(idx, 1);
            } else {
                this.cart[idx].quantity = next;
                this.cart[idx].subtotal = this.cart[idx].unit_price * next;
            }
            this.saveCart();
        },

        startEditNote(idx) {
            this.editingNoteIdx = idx;
            this.editingNoteText = this.cart[idx].kitchen_notes || '';
        },

        saveItemNote(idx) {
            this.cart[idx].kitchen_notes = this.editingNoteText.trim();
            this.editingNoteIdx = null;
            this.saveCart();
        },

        async submitOrder() {
            if (this.cart.length === 0 || this.submitting) return;
            this.submitting = true;
            this.submitError = '';

            const payload = {
                table_token: this.tableToken,
                customer_name: this.customerName.trim() || ('Tamu Meja ' + this.tableNumber),
                payment_method: this.paymentMethod,
                items: this.cart.map(item => ({
                    menu_id: item.menu_id,
                    quantity: item.quantity,
                    option_ids: (item.options || []).map(o => o.id),
                    kitchen_notes: item.kitchen_notes || null
                }))
            };

            try {
                const res = await fetch(this.storeUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken
                    },
                    body: JSON.stringify(payload)
                });

                const data = await res.json();

                if (!res.ok) {
                    this.submitError = data.message || 'Gagal mengirim pesanan.';
                    this.submitting = false;
                    return;
                }

                this.cart = [];
                this.saveCart();

                if (data.payment_method === 'midtrans') {
                    if (data.midtrans_mode === 'sandbox' && data.snap_token && window.snap) {
                        window.snap.pay(data.snap_token, {
                            onSuccess: async () => {
                                await this.verifyServerPayment(data.verify_url, false);
                                window.location.href = data.redirect_url;
                            },
                            onPending: () => { window.location.href = data.redirect_url; },
                            onError: () => { window.location.href = data.redirect_url; },
                            onClose: () => { window.location.href = data.redirect_url; }
                        });
                        return;
                    }

                    this.simOrderNumber = data.order_number;
                    this.simTotalAmount = data.total_amount;
                    this.simQrisSvg = data.simulation_qris_svg;
                    this.simVerifyUrl = data.verify_url;
                    this.simRedirectUrl = data.redirect_url;
                    this.simModalOpen = true;
                    this.submitting = false;
                    return;
                }

                window.location.href = data.redirect_url;
            } catch (e) {
                this.submitError = 'Koneksi terganggu. Silakan coba lagi.';
                this.submitting = false;
            }
        },

        async verifyServerPayment(url, simulate) {
            await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': this.csrfToken
                },
                body: JSON.stringify({ simulate: simulate })
            });
        },

        async confirmSimulatedPayment() {
            if (this.verifyingSim) return;
            this.verifyingSim = true;
            try {
                await this.verifyServerPayment(this.simVerifyUrl, true);
                window.location.href = this.simRedirectUrl;
            } catch (e) {
                this.verifyingSim = false;
            }
        },

        formatRupiah(value) {
            return 'Rp ' + Number(value || 0).toLocaleString('id-ID');
        }
    };
}
</script>
@endsection
