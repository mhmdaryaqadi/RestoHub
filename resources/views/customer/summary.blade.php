@extends('layouts.customer')

@section('title', 'Ringkasan Pesanan — Meja ' . $table->table_number . ' | RestoHub')

@section('content')
@if ($midtransConfigured)
    <script src="{{ $snapJsUrl }}" data-client-key="{{ $midtransClientKey }}"></script>
@endif

<div
    x-data="summaryApp({
        tableNumber: @js($table->table_number),
        tableToken: @js($table->qr_token),
        catalogUrl: @js(route('customer.catalog', ['token' => $table->qr_token])),
        storeUrl: @js(route('orders.store')),
        csrfToken: @js(csrf_token())
    })"
    x-init="init()"
    class="flex flex-col flex-1"
>
    {{-- Top Sticky Header --}}
    <header class="sticky top-0 z-20 bg-white/95 backdrop-blur border-b border-slate-100 px-4 py-3.5">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <a href="{{ route('customer.catalog', ['token' => $table->qr_token]) }}" class="w-10 h-10 rounded-xl bg-slate-100 border border-slate-200 flex items-center justify-center hover:bg-slate-200 transition">
                    <svg class="w-5 h-5 text-slate-800" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5"/>
                    </svg>
                </a>
                <div>
                    <p class="text-[11px] font-bold tracking-wider uppercase text-slate-400">MEJA {{ $table->table_number }}</p>
                    <h1 class="text-base font-bold text-slate-900 leading-tight">Order Summary</h1>
                </div>
            </div>
        </div>
    </header>

    <div class="px-4 pt-4 space-y-4">
        {{-- Order Header Card --}}
        <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-base font-bold text-slate-900">Ringkasan Pesanan - Meja {{ $table->table_number }}</h2>
                <span class="px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider rounded bg-slate-200 text-slate-700">DRAFT</span>
            </div>
            <p class="text-xs text-slate-500 mt-1.5">
                Pemesan: <span class="font-semibold text-slate-900" x-text="customerName"></span> • Dine-in
            </p>
        </div>

        {{-- Empty Cart State --}}
        <template x-if="cart.length === 0">
            <div class="py-12 px-6 text-center rounded-2xl border border-dashed border-slate-200 bg-slate-50/50">
                <p class="text-sm font-bold text-slate-800">Keranjang Belanja Kosong</p>
                <p class="text-xs text-slate-500 mt-1">Silakan pilih menu terlebih dahulu di katalog.</p>
                <a :href="catalogUrl" class="inline-block mt-4 px-5 py-2.5 rounded-xl bg-slate-900 text-white text-xs font-bold hover:bg-slate-800">
                    Kembali ke Buku Menu
                </a>
            </div>
        </template>

        {{-- Cart Items List --}}
        <template x-if="cart.length > 0">
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-bold tracking-wider uppercase text-slate-500">
                        ITEM DIPESAN (<span x-text="cart.length"></span> MACAM)
                    </p>
                    <p class="text-xs font-semibold text-slate-600"><span x-text="totalPortions"></span> Porsi Total</p>
                </div>

                <div class="space-y-3">
                    <template x-for="(item, idx) in cart" :key="item.uid">
                        <div class="rounded-2xl border border-slate-200 bg-white p-4 space-y-2.5">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <h3 class="text-sm font-bold text-slate-900" x-text="item.name"></h3>
                                        <span class="px-1.5 py-0.5 text-[10px] font-bold rounded bg-slate-100 text-slate-700" x-text="'x' + item.quantity"></span>
                                    </div>
                                    <template x-if="item.options && item.options.length > 0">
                                        <p class="text-xs text-slate-500 mt-1">
                                            Varian: <span class="text-slate-700" x-text="item.options.map(o => o.name).join(' • ')"></span>
                                        </p>
                                    </template>
                                </div>
                                <div class="text-right shrink-0">
                                    <p class="text-sm font-bold text-slate-900" x-text="formatRupiah(item.subtotal)"></p>
                                    <p x-show="item.quantity > 1" class="text-[11px] text-slate-400" x-text="'@ ' + formatRupiah(item.unit_price)"></p>
                                </div>
                            </div>

                            {{-- Kitchen Note Pill --}}
                            <template x-if="item.kitchen_notes && editingNoteIdx !== idx">
                                <div class="px-3 py-1.5 rounded-lg bg-amber-50 border border-amber-200 text-xs text-amber-900 italic">
                                    Catatan: <span x-text="item.kitchen_notes"></span>
                                </div>
                            </template>

                            {{-- Inline Edit Note --}}
                            <template x-if="editingNoteIdx === idx">
                                <div class="flex gap-2">
                                    <input
                                        type="text"
                                        x-model="editingNoteText"
                                        maxlength="100"
                                        placeholder="Catatan khusus dapur..."
                                        class="flex-1 rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs focus:outline-none focus:ring-1 focus:ring-slate-900"
                                    >
                                    <button type="button" @click="saveItemNote(idx)" class="px-3 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-semibold cursor-pointer">Simpan</button>
                                </div>
                            </template>

                            <div class="flex items-center justify-between pt-1 border-t border-slate-100">
                                <button
                                    type="button"
                                    @click="startEditNote(idx)"
                                    class="text-xs font-semibold text-slate-600 hover:text-slate-900 flex items-center gap-1 cursor-pointer"
                                >
                                    ✎ Ubah Catatan
                                </button>
                                <div class="inline-flex items-center gap-2.5 border border-slate-200 rounded-lg px-2 py-1">
                                    <button type="button" @click="updateQty(idx, -1)" class="w-5 h-5 flex items-center justify-center font-bold text-slate-700 hover:text-rose-600 cursor-pointer">−</button>
                                    <span class="text-xs font-bold text-slate-900 min-w-[16px] text-center" x-text="item.quantity"></span>
                                    <button type="button" @click="updateQty(idx, 1)" class="w-5 h-5 flex items-center justify-center font-bold text-slate-700 hover:text-slate-900 cursor-pointer">+</button>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <a
                    :href="catalogUrl"
                    class="w-full py-2.5 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 text-xs font-bold text-slate-800 flex items-center justify-center gap-1.5 transition"
                >
                    <span>+</span> Tambah Menu Lainnya
                </a>

                {{-- Payment Method Selection (Wireframe Hal 3) --}}
                <div class="pt-2 space-y-2.5">
                    <p class="text-xs font-bold tracking-wider uppercase text-slate-500">PILIH METODE PEMBAYARAN:</p>

                    <label
                        :class="paymentMethod === 'cash' ? 'border-slate-900 bg-slate-50' : 'border-slate-200 bg-white'"
                        class="block rounded-2xl border p-4 cursor-pointer transition"
                    >
                        <div class="flex items-start gap-3">
                            <input type="radio" name="payment_method" value="cash" x-model="paymentMethod" class="mt-1 accent-slate-900">
                            <div class="flex-1">
                                <div class="flex items-center gap-2">
                                    <span class="text-sm font-bold text-slate-900">Bayar di Kasir</span>
                                    <span class="px-2 py-0.5 text-[10px] font-semibold rounded bg-slate-200 text-slate-700">Default</span>
                                </div>
                                <p class="text-xs text-slate-500 mt-0.5">Bayar tunai/debit langsung di meja kasir setelah pesan.</p>
                            </div>
                        </div>
                    </label>

                    <label
                        :class="paymentMethod === 'midtrans' ? 'border-slate-900 bg-slate-50' : 'border-slate-200 bg-white'"
                        class="block rounded-2xl border p-4 cursor-pointer transition"
                    >
                        <div class="flex items-start gap-3">
                            <input type="radio" name="payment_method" value="midtrans" x-model="paymentMethod" class="mt-1 accent-slate-900">
                            <div class="flex-1">
                                <div class="flex items-center gap-2">
                                    <span class="text-sm font-bold text-slate-900">Scan QRIS / Midtrans</span>
                                    <span class="px-2 py-0.5 text-[10px] font-semibold rounded bg-emerald-100 text-emerald-700">Cepat</span>
                                </div>
                                <p class="text-xs text-slate-500 mt-0.5">Pembayaran instan QRIS / e-wallet / mobile banking.</p>
                            </div>
                        </div>
                    </label>
                </div>

                {{-- Pricing Summary (PB1 10%) --}}
                <div class="rounded-2xl border border-slate-200 bg-white p-4 space-y-2">
                    <div class="flex justify-between text-xs text-slate-600">
                        <span>Subtotal Makanan (<span x-text="totalPortions"></span> item)</span>
                        <span class="font-semibold text-slate-900" x-text="formatRupiah(subtotal)"></span>
                    </div>
                    <div class="flex justify-between text-xs text-slate-600">
                        <span>Pajak PB1 (10%)</span>
                        <span class="font-semibold text-slate-900" x-text="formatRupiah(taxAmount)"></span>
                    </div>
                    <div class="pt-2 border-t border-slate-100 flex justify-between items-center">
                        <span class="text-sm font-bold text-slate-900">Total Pembayaran</span>
                        <span class="text-lg font-extrabold text-slate-900" x-text="formatRupiah(totalAmount)"></span>
                    </div>
                </div>

                {{-- Error Banner --}}
                <div x-show="submitError" x-text="submitError" x-cloak class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs font-semibold text-rose-700"></div>

                {{-- Submit CTA --}}
                <button
                    type="button"
                    @click="submitOrder()"
                    :disabled="submitting"
                    class="w-full py-4 px-5 rounded-2xl bg-slate-900 hover:bg-slate-800 disabled:opacity-60 text-white text-sm font-bold flex items-center justify-center gap-2 shadow-lg cursor-pointer transition"
                >
                    <span x-show="!submitting">Konfirmasi & Kirim Pesanan</span>
                    <span x-show="submitting" x-cloak>Memproses Pesanan...</span>
                </button>
                <p class="text-[11px] text-slate-400 text-center pb-4">
                    Pesanan akan diteruskan ke kasir dan sistem dapur RestoHub.
                </p>
            </div>
        </template>
    </div>

    {{-- Simulation QRIS Modal (Dual-Mode Fallback) --}}
    <div x-show="simModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs"></div>
        <div class="relative bg-white rounded-3xl w-full max-w-sm p-6 text-center shadow-2xl space-y-4">
            <span class="px-3 py-1 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-700">
                Midtrans QRIS Simulasi
            </span>
            <h3 class="text-lg font-extrabold text-slate-900" x-text="'Tagihan #' + simOrderNumber"></h3>
            <p class="text-xs text-slate-500">Pindai kode QRIS di bawah ini atau klik tombol simulasi untuk menguji pembayaran lunas otomatis.</p>

            <div class="flex justify-center">
                <div class="p-3 rounded-2xl border border-slate-200 bg-white inline-block" x-html="simQrisSvg"></div>
            </div>

            <p class="text-xl font-extrabold text-slate-900" x-text="formatRupiah(simTotalAmount)"></p>

            <button
                type="button"
                @click="confirmSimulatedPayment()"
                :disabled="verifyingSim"
                class="w-full py-3.5 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold cursor-pointer transition"
            >
                <span x-show="!verifyingSim">Simulasikan Pembayaran Lunas</span>
                <span x-show="verifyingSim" x-cloak>Memverifikasi...</span>
            </button>
            <a :href="simRedirectUrl" class="block text-xs font-semibold text-slate-500 hover:text-slate-800">
                Bayar Nanti & Lihat Status Pesanan
            </a>
        </div>
    </div>
</div>

<script>
function summaryApp(config) {
    return {
        tableNumber: config.tableNumber,
        tableToken: config.tableToken,
        catalogUrl: config.catalogUrl,
        storeUrl: config.storeUrl,
        csrfToken: config.csrfToken,

        customerName: '',
        cart: [],
        paymentMethod: 'cash',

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
                customer_name: this.customerName,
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
                    this.submitError = data.message || 'Gagal mengirim pesanan. Periksa kembali keranjang Anda.';
                    this.submitting = false;
                    return;
                }

                // Clear cart once order persisted in DB
                this.cart = [];
                this.saveCart();

                if (data.payment_method === 'midtrans') {
                    if (data.midtrans_mode === 'sandbox' && data.snap_token && window.snap) {
                        window.snap.pay(data.snap_token, {
                            onSuccess: async () => {
                                await this.verifyServerPayment(data.verify_url, false);
                                window.location.href = data.redirect_url;
                            },
                            onPending: () => {
                                window.location.href = data.redirect_url;
                            },
                            onError: () => {
                                window.location.href = data.redirect_url;
                            },
                            onClose: () => {
                                window.location.href = data.redirect_url;
                            }
                        });
                        return;
                    }

                    // Dual-mode simulation modal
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
