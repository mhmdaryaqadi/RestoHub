@extends('layouts.customer')

@section('title', 'Buku Menu Meja ' . $table->table_number . ' — RestoHub')

@section('content')
<div
    x-data="catalogApp({
        tableToken: @js($table->qr_token),
        tableNumber: @js($table->table_number),
        menus: @js($menusPayload),
        checkoutUrl: @js(route('customer.summary')),
    })"
    x-init="init()"
    @keydown.escape.window="sheetOpen = false"
    class="flex-1 flex flex-col"
>
    {{-- Appetite-First Warm Header & Table Identity --}}
    <header class="bg-white border-b border-stone-200/80 px-4 pt-4 pb-3 sticky top-0 z-20">
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-[#EA580C] text-white flex items-center justify-center shadow-xs">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25"/>
                    </svg>
                </div>
                <div>
                    <h1 class="text-base font-extrabold text-stone-900 tracking-tight leading-none">RestoHub</h1>
                    <p class="text-[11px] font-medium text-stone-500 mt-1">{{ $table->floor }} • Kapasitas {{ $table->capacity }} org</p>
                </div>
            </div>

            <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-orange-50 border border-orange-200 text-xs font-extrabold text-orange-800">
                <span class="w-2 h-2 rounded-full bg-[#EA580C]"></span>
                Meja {{ $table->table_number }}
            </div>
        </div>

        {{-- Search & Category Pills --}}
        <div class="mt-3 space-y-2.5">
            <div class="relative">
                <svg class="w-4 h-4 text-stone-400 absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/>
                </svg>
                <input
                    type="text"
                    x-model.trim="searchQuery"
                    placeholder="Cari mie, nasi goreng, atau minuman..."
                    class="w-full pl-10 pr-4 py-2 rounded-2xl bg-stone-100 border border-stone-200/80 text-xs font-medium text-stone-900 placeholder-stone-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-400 transition"
                >
            </div>

            <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-0.5">
                <button
                    type="button"
                    @click="activeCategory = 'all'"
                    class="px-3.5 py-1.5 rounded-full text-xs font-bold shrink-0 transition cursor-pointer"
                    :class="activeCategory === 'all' ? 'bg-[#EA580C] text-white shadow-xs' : 'bg-stone-100 text-stone-600 hover:bg-stone-200'"
                >Semua</button>
                @foreach ($categories as $category)
                    <button
                        type="button"
                        @click="activeCategory = {{ $category->id }}"
                        class="px-3.5 py-1.5 rounded-full text-xs font-bold shrink-0 transition cursor-pointer"
                        :class="activeCategory === {{ $category->id }} ? 'bg-[#EA580C] text-white shadow-xs' : 'bg-stone-100 text-stone-600 hover:bg-stone-200'"
                    >{{ $category->name }}</button>
                @endforeach
            </div>
        </div>
    </header>

    <div class="p-4 space-y-4">
        {{-- Table Welcome & Guest Name Bar --}}
        <section class="bg-stone-900 text-white rounded-3xl p-4 shadow-md flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-[11px] font-semibold text-orange-300">Selamat datang di Meja {{ $table->table_number }}</p>
                <p class="text-sm font-bold truncate mt-0.5" x-text="'Pemesan: ' + customerName"></p>
            </div>
            <button
                type="button"
                @click="editingGuest = !editingGuest"
                class="px-3 py-1.5 rounded-xl bg-white/10 hover:bg-white/20 text-xs font-semibold text-white shrink-0 transition cursor-pointer"
            >Ubah Nama</button>
        </section>

        <div x-show="editingGuest" x-cloak x-transition class="bg-white rounded-2xl border border-stone-200 p-3 flex items-center gap-2 shadow-xs">
            <input
                type="text"
                x-model="customerNameInput"
                @keydown.enter="saveGuestName()"
                placeholder="Nama Anda (mis. Budi)"
                class="flex-1 rounded-xl border border-stone-200 px-3 py-2 text-xs font-medium focus:outline-none focus:border-orange-500"
            >
            <button type="button" @click="saveGuestName()" class="px-4 py-2 rounded-xl bg-[#EA580C] text-white text-xs font-bold cursor-pointer">
                Simpan
            </button>
        </div>

        {{-- Active Table Orders Banner (if customer already ordered in this table session) --}}
        @if ($activeTableOrders->isNotEmpty())
            <div class="bg-orange-50 border border-orange-200 rounded-2xl p-3.5 space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-extrabold text-orange-950">Pesanan Aktif di Meja Ini</span>
                    <span class="text-[11px] font-semibold text-orange-700">{{ $activeTableOrders->count() }} pesanan</span>
                </div>
                <div class="flex flex-wrap gap-2">
                    @foreach ($activeTableOrders as $ord)
                        <a href="{{ route('customer.tracking', $ord) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white border border-orange-200 text-xs font-bold text-stone-800 hover:border-orange-400 transition">
                            <span class="tabular-nums">{{ $ord->order_number }}</span>
                            <span class="text-[10px] px-1.5 py-0.5 rounded-full {{ $ord->payment_status === 'paid' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">
                                {{ $ord->payment_status === 'paid' ? 'Lunas' : 'Belum Bayar' }}
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Responsive Menu Grid (1-col Mobile / 2-col Tablet) --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
            <template x-for="menu in filteredMenus" :key="menu.id">
                <article
                    class="bg-white rounded-3xl border border-stone-200/80 p-3 shadow-xs flex gap-3.5 transition"
                    :class="menu.is_available ? 'hover:border-orange-300' : 'opacity-65'"
                >
                    {{-- Photo Thumbnail --}}
                    <div class="relative w-24 h-24 sm:w-28 sm:h-28 rounded-2xl overflow-hidden bg-stone-100 shrink-0">
                        <template x-if="menu.image_url">
                            <img :src="menu.image_url" :alt="menu.name" class="w-full h-full object-cover">
                        </template>
                        <template x-if="!menu.image_url">
                            <div class="w-full h-full flex items-center justify-center text-stone-400 text-[11px] font-semibold">Menu</div>
                        </template>
                        <template x-if="menu.badge">
                            <span
                                class="absolute top-1.5 left-1.5 px-2 py-0.5 rounded-full text-[10px] font-extrabold shadow-xs"
                                :class="badgeClass(menu)"
                                x-text="menu.badge"
                            ></span>
                        </template>
                    </div>

                    {{-- Dish Details --}}
                    <div class="flex-1 min-w-0 flex flex-col justify-between py-0.5">
                        <div>
                            <h2 class="text-sm font-extrabold text-stone-900 leading-snug" x-text="menu.name"></h2>
                            <p class="text-[11px] text-stone-500 mt-1 line-clamp-2 leading-relaxed" x-text="menu.description"></p>
                        </div>

                        <div class="mt-2.5 flex items-center justify-between gap-2">
                            <span class="text-sm font-extrabold text-[#EA580C] tabular-nums" x-text="formatRupiah(menu.base_price)"></span>

                            <template x-if="!menu.is_available">
                                <span class="px-2.5 py-1 rounded-xl bg-stone-100 text-stone-500 text-[11px] font-bold">Habis</span>
                            </template>

                            <template x-if="menu.is_available">
                                <div class="flex items-center gap-1.5">
                                    <template x-if="menuQtyInCart(menu.id) > 0">
                                        <span class="px-2 py-1 rounded-xl bg-orange-50 text-orange-800 text-[11px] font-extrabold tabular-nums" x-text="menuQtyInCart(menu.id) + 'x'"></span>
                                    </template>
                                    <button
                                        type="button"
                                        @click="openMenuSheet(menu)"
                                        class="px-3.5 py-1.5 rounded-xl bg-[#EA580C] hover:bg-orange-700 text-white text-xs font-bold transition cursor-pointer shadow-xs"
                                        x-text="menuQtyInCart(menu.id) > 0 ? '+ Lagi' : '+ Pesan'"
                                    ></button>
                                </div>
                            </template>
                        </div>
                    </div>
                </article>
            </template>

            <div x-show="filteredMenus.length === 0" x-cloak class="md:col-span-2 py-12 text-center bg-white rounded-3xl border border-stone-200">
                <p class="text-xs font-bold text-stone-500">Menu tidak ditemukan</p>
                <p class="text-[11px] text-stone-400 mt-1">Coba kata kunci atau pilih kategori lain.</p>
            </div>
        </div>
    </div>

    {{-- Floating Cart Bar --}}
    <div x-show="totalQty > 0" x-cloak x-transition class="fixed bottom-16 left-0 right-0 z-30 px-4 pointer-events-none">
        <div class="max-w-md md:max-w-3xl mx-auto pointer-events-auto">
            <a
                :href="checkoutUrl"
                class="flex items-center justify-between bg-stone-900 hover:bg-stone-800 text-white rounded-2xl px-4 py-3.5 shadow-xl shadow-stone-900/25 transition"
            >
                <div class="flex items-center gap-3">
                    <span class="w-8 h-8 rounded-xl bg-[#EA580C] text-white text-xs font-extrabold flex items-center justify-center tabular-nums" x-text="totalQty"></span>
                    <div>
                        <p class="text-xs font-bold text-white">Lihat Ringkasan Pesanan</p>
                        <p class="text-[11px] text-stone-300 tabular-nums" x-text="totalQty + ' item • Belum termasuk PB1 10%'"></p>
                    </div>
                </div>
                <div class="flex items-center gap-1.5 text-sm font-extrabold text-orange-400 tabular-nums">
                    <span x-text="formatRupiah(cartSubtotal)"></span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/>
                    </svg>
                </div>
            </a>
        </div>
    </div>

    {{-- Bottom Sheet Customization Modal --}}
    <div x-show="sheetOpen" x-cloak class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-stone-950/60 backdrop-blur-[2px]">
        <div @click.outside="sheetOpen = false" class="bg-white w-full max-w-md sm:rounded-3xl rounded-t-3xl overflow-hidden shadow-2xl flex flex-col max-h-[90vh]">
            {{-- Sheet Dish Preview --}}
            <div class="relative h-44 bg-stone-100 shrink-0">
                <template x-if="selectedMenu?.image_url">
                    <img :src="selectedMenu.image_url" :alt="selectedMenu.name" class="w-full h-full object-cover">
                </template>
                <button
                    type="button"
                    @click="sheetOpen = false"
                    class="absolute top-3 right-3 w-8 h-8 rounded-full bg-white/90 text-stone-800 font-bold text-xs flex items-center justify-center shadow cursor-pointer"
                >X</button>
            </div>

            <div class="p-4 border-b border-stone-100">
                <h3 class="text-lg font-extrabold text-stone-900" x-text="selectedMenu?.name"></h3>
                <p class="text-xs text-stone-500 mt-0.5" x-text="selectedMenu?.description"></p>
                <p class="text-sm font-extrabold text-[#EA580C] tabular-nums mt-2" x-text="formatRupiah(selectedMenu?.base_price || 0)"></p>
            </div>

            <div class="p-4 overflow-y-auto space-y-4 rh-scroll">
                <template x-for="group in (selectedMenu?.modifier_groups || [])" :key="group.id">
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-extrabold text-stone-900" x-text="group.name"></span>
                            <span
                                class="text-[10px] font-bold px-2 py-0.5 rounded-full"
                                :class="group.is_required ? 'bg-orange-100 text-orange-800' : 'bg-stone-100 text-stone-600'"
                                x-text="group.is_required ? 'Wajib Pilih 1' : ('Opsional maks ' + group.max_selection)"
                            ></span>
                        </div>
                        <div class="space-y-1.5">
                            <template x-for="opt in group.options" :key="opt.id">
                                <button
                                    type="button"
                                    @click="toggleOption(group, opt)"
                                    class="w-full px-3.5 py-2.5 rounded-2xl border text-left text-xs flex items-center justify-between transition cursor-pointer"
                                    :class="isOptionSelected(opt.id) ? 'border-[#EA580C] bg-orange-50 text-orange-950 font-bold' : 'border-stone-200 text-stone-700 hover:bg-stone-50'"
                                >
                                    <span x-text="opt.name"></span>
                                    <span class="tabular-nums text-[11px]" x-text="opt.extra_price > 0 ? ('+ ' + formatRupiah(opt.extra_price)) : 'Gratis'"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                </template>

                <div>
                    <label class="block text-xs font-extrabold text-stone-800 mb-1.5">Catatan Khusus Dapur (Opsional)</label>
                    <input
                        type="text"
                        x-model="sheetNote"
                        maxlength="100"
                        placeholder="Mis. tanpa daun bawang, kuah dipisah"
                        class="w-full rounded-2xl border border-stone-200 px-3.5 py-2.5 text-xs focus:outline-none focus:border-orange-500"
                    >
                </div>
            </div>

            <div class="p-4 border-t border-stone-100 bg-[#FAF9F6] flex items-center gap-3">
                <div class="inline-flex items-center gap-2 bg-white border border-stone-200 rounded-2xl p-1">
                    <button type="button" @click="sheetQty = Math.max(1, sheetQty - 1)" class="w-9 h-9 rounded-xl hover:bg-stone-100 font-bold text-sm cursor-pointer">-</button>
                    <span class="w-6 text-center text-sm font-extrabold tabular-nums" x-text="sheetQty"></span>
                    <button type="button" @click="sheetQty++" class="w-9 h-9 rounded-xl hover:bg-stone-100 font-bold text-sm cursor-pointer">+</button>
                </div>
                <button
                    type="button"
                    @click="addToCart()"
                    class="flex-1 py-3 px-4 rounded-2xl bg-[#EA580C] hover:bg-orange-700 text-white text-xs sm:text-sm font-extrabold transition cursor-pointer shadow-sm tabular-nums"
                >
                    Tambah • <span x-text="formatRupiah(sheetLineTotal)"></span>
                </button>
            </div>
        </div>
    </div>

    {{-- Bottom Navigation Bar --}}
    <nav class="fixed bottom-0 left-0 right-0 z-20 bg-white border-t border-stone-200">
        <div class="max-w-md md:max-w-3xl mx-auto grid grid-cols-3 h-14 text-[11px]">
            <a href="{{ route('customer.catalog', ['token' => $table->qr_token]) }}" class="flex flex-col items-center justify-center text-[#EA580C] font-bold">
                <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25"/>
                </svg>
                Buku Menu
            </a>
            <a href="{{ route('customer.summary') }}" class="flex flex-col items-center justify-center text-stone-500 hover:text-stone-900">
                <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007Z"/>
                </svg>
                Keranjang (<span x-text="totalQty"></span>)
            </a>
            <a href="{{ $lastOrderNumber ? route('customer.tracking', ['order' => $lastOrderNumber]) : route('customer.summary') }}" class="flex flex-col items-center justify-center text-stone-500 hover:text-stone-900">
                <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
                </svg>
                Status Order
            </a>
        </div>
    </nav>
</div>

<script>
function catalogApp(config) {
    return {
        tableToken: config.tableToken,
        tableNumber: config.tableNumber,
        menus: config.menus,
        checkoutUrl: config.checkoutUrl,

        activeCategory: 'all',
        searchQuery: '',

        customerName: '',
        customerNameInput: '',
        editingGuest: false,

        cart: [],

        sheetOpen: false,
        selectedMenu: null,
        selectedOptionsMap: {},
        sheetNote: '',
        sheetQty: 1,

        get storageCartKey() {
            return 'restohub_cart_' + this.tableToken;
        },

        get storageNameKey() {
            return 'restohub_customer_' + this.tableToken;
        },

        init() {
            this.customerName = localStorage.getItem(this.storageNameKey) || ('Tamu Meja ' + this.tableNumber);
            this.customerNameInput = this.customerName;
            try {
                const raw = localStorage.getItem(this.storageCartKey);
                this.cart = raw ? JSON.parse(raw) : [];
            } catch (e) {
                this.cart = [];
            }
        },

        saveGuestName() {
            const clean = this.customerNameInput.trim();
            this.customerName = clean || ('Tamu Meja ' + this.tableNumber);
            localStorage.setItem(this.storageNameKey, this.customerName);
            this.editingGuest = false;
        },

        get filteredMenus() {
            const q = this.searchQuery.toLowerCase();
            return this.menus.filter(m => {
                const catOk = this.activeCategory === 'all' || m.category_id === this.activeCategory;
                const queryOk = !q || m.name.toLowerCase().includes(q) || (m.description || '').toLowerCase().includes(q);
                return catOk && queryOk;
            });
        },

        get totalQty() {
            return this.cart.reduce((sum, item) => sum + item.quantity, 0);
        },

        get cartSubtotal() {
            return this.cart.reduce((sum, item) => sum + item.subtotal, 0);
        },

        menuQtyInCart(menuId) {
            return this.cart.filter(i => i.menu_id === menuId).reduce((sum, i) => sum + i.quantity, 0);
        },

        openMenuSheet(menu) {
            if (!menu.is_available) return;
            this.selectedMenu = menu;
            this.selectedOptionsMap = {};
            (menu.modifier_groups || []).forEach(group => {
                this.selectedOptionsMap[group.id] = [];
                if (group.is_required && group.options.length > 0) {
                    this.selectedOptionsMap[group.id] = [group.options[0]];
                }
            });
            this.sheetNote = '';
            this.sheetQty = 1;
            this.sheetOpen = true;
        },

        isOptionSelected(optionId) {
            return Object.values(this.selectedOptionsMap).some(list => list.some(o => o.id === optionId));
        },

        toggleOption(group, opt) {
            const current = this.selectedOptionsMap[group.id] || [];
            const exists = current.some(o => o.id === opt.id);
            if (group.max_selection === 1) {
                this.selectedOptionsMap[group.id] = [opt];
                return;
            }
            if (exists) {
                this.selectedOptionsMap[group.id] = current.filter(o => o.id !== opt.id);
            } else if (current.length < group.max_selection) {
                this.selectedOptionsMap[group.id] = [...current, opt];
            }
        },

        get sheetLineTotal() {
            if (!this.selectedMenu) return 0;
            const extra = Object.values(this.selectedOptionsMap).flat().reduce((sum, o) => sum + o.extra_price, 0);
            return (this.selectedMenu.base_price + extra) * this.sheetQty;
        },

        addToCart() {
            if (!this.selectedMenu) return;
            const chosen = Object.values(this.selectedOptionsMap).flat();
            const optionIds = chosen.map(o => o.id).sort((a, b) => a - b);
            const extraPrice = chosen.reduce((sum, o) => sum + o.extra_price, 0);
            const unitPrice = this.selectedMenu.base_price + extraPrice;
            const cleanNote = this.sheetNote.trim();

            const matchIdx = this.cart.findIndex(item =>
                item.menu_id === this.selectedMenu.id &&
                JSON.stringify((item.options || []).map(o => o.id).sort((a, b) => a - b)) === JSON.stringify(optionIds) &&
                (item.kitchen_notes || '') === cleanNote
            );

            if (matchIdx > -1) {
                this.cart[matchIdx].quantity += this.sheetQty;
                this.cart[matchIdx].subtotal = this.cart[matchIdx].unit_price * this.cart[matchIdx].quantity;
            } else {
                this.cart.push({
                    menu_id: this.selectedMenu.id,
                    name: this.selectedMenu.name,
                    image_url: this.selectedMenu.image_url,
                    unit_price: unitPrice,
                    quantity: this.sheetQty,
                    subtotal: unitPrice * this.sheetQty,
                    options: chosen,
                    kitchen_notes: cleanNote,
                });
            }

            localStorage.setItem(this.storageCartKey, JSON.stringify(this.cart));
            this.sheetOpen = false;
        },

        badgeClass(menu) {
            if (!menu.is_available) return 'bg-stone-900 text-white';
            if (menu.badge === 'Pedas') return 'bg-rose-600 text-white';
            if (menu.badge === 'Segar') return 'bg-emerald-600 text-white';
            return 'bg-amber-400 text-stone-950';
        },

        formatRupiah(value) {
            return 'Rp ' + Number(value || 0).toLocaleString('id-ID');
        },
    };
}
</script>
@endsection
