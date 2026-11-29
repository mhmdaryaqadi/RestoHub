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
    <header class="bg-white/95 backdrop-blur-md border-b border-stone-200/80 px-4 pt-4 pb-3 sticky top-0 z-20">
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-9 h-9 rounded-xl bg-[#EA580C] text-white flex items-center justify-center shadow-xs shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <h1 class="text-base font-extrabold text-stone-900 tracking-tight leading-none">RestoHub</h1>
                    <p class="text-[11px] font-medium text-stone-500 mt-1 truncate">{{ $table->floor }} • Kapasitas {{ $table->capacity }} org</p>
                </div>
            </div>

            <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-orange-50 border border-orange-200 text-xs font-extrabold text-orange-800 shrink-0 tabular-nums">
                <span class="w-2 h-2 rounded-full bg-[#EA580C]"></span>
                Meja {{ $table->table_number }}
            </div>
        </div>

        {{-- Search & Category Pills --}}
        <div class="mt-3 space-y-2.5">
            <div class="relative">
                <svg class="w-4 h-4 text-stone-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/>
                </svg>
                <input
                    type="text"
                    x-model.trim="searchQuery"
                    placeholder="Cari mie, nasi goreng, atau minuman..."
                    class="w-full pl-10 pr-4 py-2 rounded-2xl bg-stone-100 border border-stone-200/80 text-xs font-medium text-stone-900 placeholder-stone-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-400 transition duration-150"
                >
            </div>

            <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-0.5">
                <button
                    type="button"
                    @click="selectCategory('all')"
                    class="px-3.5 py-1.5 rounded-full text-xs font-bold shrink-0 transition duration-150 active:scale-95 cursor-pointer"
                    :class="activeCategory === 'all' ? 'bg-[#EA580C] text-white shadow-xs' : 'bg-stone-100 text-stone-600 hover:bg-stone-200'"
                >Semua</button>
                @foreach ($categories as $category)
                    <button
                        type="button"
                        @click="selectCategory({{ $category->id }})"
                        class="px-3.5 py-1.5 rounded-full text-xs font-bold shrink-0 transition duration-150 active:scale-95 cursor-pointer"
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
                <p class="text-sm font-bold truncate mt-0.5" x-text="'Pemesan: ' + customerName">Pemesan: Tamu Meja {{ $table->table_number }}</p>
            </div>
            <button
                type="button"
                @click="editingGuest = !editingGuest"
                class="px-3 py-1.5 rounded-xl bg-white/10 hover:bg-white/20 text-xs font-semibold text-white shrink-0 transition duration-150 active:scale-95 cursor-pointer"
            >Ubah Nama</button>
        </section>

        <div
            x-show="editingGuest"
            x-cloak
            x-transition:enter="transition rh-spring duration-200 rh-gpu"
            x-transition:enter-start="opacity-0 -translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 -translate-y-1"
            class="bg-white rounded-2xl border border-stone-200 p-3 flex items-center gap-2 shadow-xs"
        >
            <input
                type="text"
                x-model="customerNameInput"
                @keydown.enter="saveGuestName()"
                placeholder="Nama Anda (mis. Budi)"
                class="flex-1 rounded-xl border border-stone-200 px-3 py-2 text-xs font-medium focus:outline-none focus:border-orange-500"
            >
            <button type="button" @click="saveGuestName()" class="px-4 py-2 rounded-xl bg-[#EA580C] text-white text-xs font-bold transition active:scale-95 cursor-pointer">
                Simpan
            </button>
        </div>

        {{-- Active Table Orders Banner --}}
        @if ($activeTableOrders->isNotEmpty())
            <div class="bg-orange-50 border border-orange-200 rounded-2xl p-3.5 space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-extrabold text-orange-950">Pesanan Aktif di Meja Ini</span>
                    <span class="text-[11px] font-semibold text-orange-700">{{ $activeTableOrders->count() }} pesanan</span>
                </div>
                <div class="flex flex-wrap gap-2">
                    @foreach ($activeTableOrders as $ord)
                        <a href="{{ route('customer.tracking', $ord) }}" data-rh-nav class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white border border-orange-200 text-xs font-bold text-stone-800 hover:border-orange-400 transition active:scale-95">
                            <span class="tabular-nums">{{ $ord->order_number }}</span>
                            <span class="text-[10px] px-1.5 py-0.5 rounded-full {{ $ord->order_status === 'pending' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-50 text-emerald-700' }}">
                                {{ $ord->order_status === 'pending' ? 'Menunggu Kasir' : ($ord->payment_status === 'paid' ? 'Lunas' : 'Diproses') }}
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Initial Pre-Hydration Symmetrical Skeleton Grid (Zero Flash Before JS Mounts) --}}
        <div x-show="!hydrated" class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
            @for ($i = 0; $i < 4; $i++)
                <div class="bg-white rounded-3xl border border-stone-200/80 p-3 flex gap-3.5">
                    <div class="w-24 h-24 sm:w-28 sm:h-28 rounded-2xl rh-skeleton shrink-0"></div>
                    <div class="flex-1 flex flex-col justify-between py-1">
                        <div class="space-y-2">
                            <div class="w-3/4 h-4 rounded-lg rh-skeleton"></div>
                            <div class="w-full h-3 rounded-lg rh-skeleton"></div>
                            <div class="w-2/3 h-3 rounded-lg rh-skeleton"></div>
                        </div>
                        <div class="flex items-center justify-between pt-2">
                            <div class="w-20 h-4 rounded-lg rh-skeleton"></div>
                            <div class="w-20 h-8 rounded-xl rh-skeleton"></div>
                        </div>
                    </div>
                </div>
            @endfor
        </div>

        {{-- Symmetrical Responsive Menu Grid --}}
        <div
            x-show="hydrated"
            x-cloak
            x-transition:enter="transition rh-spring duration-200 rh-gpu"
            x-transition:enter-start="opacity-0 translate-y-1.5"
            x-transition:enter-end="opacity-100 translate-y-0"
            class="grid grid-cols-1 md:grid-cols-2 gap-3.5 items-stretch"
        >
            <template x-for="menu in filteredMenus" :key="menu.id">
                <article
                    class="h-full bg-white rounded-3xl border border-stone-200/80 p-3 shadow-xs flex gap-3.5 transition duration-200 rh-gpu"
                    :class="menu.is_available ? 'hover:border-orange-300 hover:shadow-md' : 'opacity-65'"
                >
                    {{-- Photo Thumbnail with Real Load-Aware Shimmer Skeleton --}}
                    <div
                        x-data="{ imgLoaded: false }"
                        class="relative w-24 h-24 sm:w-28 sm:h-28 rounded-2xl overflow-hidden shrink-0 rh-skeleton"
                    >
                        <template x-if="menu.image_url">
                            <img
                                :src="menu.image_url"
                                :alt="menu.name"
                                loading="lazy"
                                decoding="async"
                                x-init="if ($el.complete && $el.naturalWidth > 0) imgLoaded = true"
                                x-on:load="imgLoaded = true"
                                x-on:error="imgLoaded = true"
                                :class="imgLoaded ? 'opacity-100 scale-100' : 'opacity-0 scale-[1.02]'"
                                class="w-full h-full object-cover transition duration-300 rh-spring rh-gpu"
                            >
                        </template>
                        <template x-if="!menu.image_url">
                            <div class="w-full h-full flex items-center justify-center text-stone-400 text-[11px] font-semibold bg-stone-100">Menu</div>
                        </template>
                        <template x-if="menu.badge">
                            <span
                                class="absolute top-1.5 left-1.5 px-2 py-0.5 rounded-full text-[10px] font-extrabold shadow-xs z-10"
                                :class="badgeClass(menu)"
                                x-text="menu.badge"
                            ></span>
                        </template>
                    </div>

                    {{-- Uniform-Height Dish Details --}}
                    <div class="flex-1 min-w-0 flex flex-col justify-between py-0.5">
                        <div>
                            <h2 class="text-sm font-extrabold text-stone-900 leading-snug line-clamp-1" x-text="menu.name"></h2>
                            <p class="text-[11px] text-stone-500 mt-1 line-clamp-2 leading-relaxed min-h-[36px]" x-text="menu.description"></p>
                        </div>

                        <div class="mt-auto pt-2 flex items-center justify-between gap-2">
                            <span class="text-sm font-extrabold text-[#EA580C] tabular-nums whitespace-nowrap" x-text="formatRupiah(menu.base_price)"></span>

                            <template x-if="!menu.is_available">
                                <span class="px-3 py-1.5 rounded-xl bg-stone-100 text-stone-500 text-[11px] font-bold">Habis</span>
                            </template>

                            <template x-if="menu.is_available">
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <template x-if="menuQtyInCart(menu.id) > 0">
                                        <span class="px-2 py-1 rounded-xl bg-orange-50 border border-orange-200 text-orange-800 text-[11px] font-extrabold tabular-nums" x-text="menuQtyInCart(menu.id) + 'x'"></span>
                                    </template>
                                    <button
                                        type="button"
                                        @click="openMenuSheet(menu)"
                                        class="px-3.5 py-1.5 rounded-xl bg-[#EA580C] hover:bg-orange-700 text-white text-xs font-bold transition duration-150 active:scale-95 cursor-pointer shadow-xs whitespace-nowrap"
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

    {{-- Smooth 60fps Floating Cart Bar --}}
    <div
        x-show="totalQty > 0"
        x-cloak
        x-transition:enter="transition rh-spring duration-250 rh-gpu"
        x-transition:enter-start="opacity-0 translate-y-6"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150 rh-gpu"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 translate-y-4"
        class="fixed bottom-20 left-0 right-0 z-25 px-4 pointer-events-none"
    >
        <div class="max-w-md md:max-w-3xl mx-auto pointer-events-auto">
            <a
                :href="checkoutUrl"
                data-rh-nav
                class="flex items-center justify-between bg-stone-900 hover:bg-stone-800 text-white rounded-2xl px-4 py-3.5 shadow-xl shadow-stone-900/25 transition duration-150 active:scale-[0.98]"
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

    {{-- 60fps Bottom Sheet Customization Modal --}}
    <div
        x-show="sheetOpen"
        x-cloak
        x-transition:enter="transition ease-out duration-200 rh-gpu"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150 rh-gpu"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-stone-950/60 backdrop-blur-[2px]"
    >
        <div
            x-show="sheetOpen"
            @click.outside="sheetOpen = false"
            x-transition:enter="transition rh-spring duration-300 rh-gpu"
            x-transition:enter-start="opacity-0 translate-y-10 sm:translate-y-4 sm:scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave="transition ease-in duration-150 rh-gpu"
            x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave-end="opacity-0 translate-y-8 sm:translate-y-3 sm:scale-95"
            class="bg-white w-full max-w-md sm:rounded-3xl rounded-t-3xl overflow-hidden shadow-2xl flex flex-col max-h-[90vh]"
        >
            <div class="relative h-44 bg-stone-100 shrink-0 rh-skeleton">
                <template x-if="selectedMenu?.image_url">
                    <img :src="selectedMenu.image_url" :alt="selectedMenu.name" class="w-full h-full object-cover">
                </template>
                <button
                    type="button"
                    @click="sheetOpen = false"
                    class="absolute top-3 right-3 w-8 h-8 rounded-full bg-white/95 text-stone-800 font-bold text-xs flex items-center justify-center shadow transition active:scale-90 cursor-pointer"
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
                                    class="w-full px-3.5 py-2.5 rounded-2xl border text-left text-xs flex items-center justify-between transition duration-150 active:scale-[0.98] cursor-pointer"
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
                    <button type="button" @click="sheetQty = Math.max(1, sheetQty - 1)" class="w-9 h-9 rounded-xl hover:bg-stone-100 font-bold text-sm transition active:scale-90 cursor-pointer">-</button>
                    <span class="w-6 text-center text-sm font-extrabold tabular-nums" x-text="sheetQty"></span>
                    <button type="button" @click="sheetQty++" class="w-9 h-9 rounded-xl hover:bg-stone-100 font-bold text-sm transition active:scale-90 cursor-pointer">+</button>
                </div>
                <button
                    type="button"
                    @click="addToCart()"
                    class="flex-1 py-3 px-4 rounded-2xl bg-[#EA580C] hover:bg-orange-700 text-white text-xs sm:text-sm font-extrabold transition duration-150 active:scale-[0.98] cursor-pointer shadow-sm tabular-nums"
                >
                    Tambah • <span x-text="formatRupiah(sheetLineTotal)"></span>
                </button>
            </div>
        </div>
    </div>

    {{-- Symmetrical 3-Column Bottom Navigation --}}
    @include('customer.partials.bottom-nav', [
        'active' => 'catalog',
        'catalogUrl' => route('customer.catalog', ['token' => $table->qr_token]),
        'summaryUrl' => route('customer.summary'),
        'trackingUrl' => $lastOrderNumber ? route('customer.tracking', ['order' => $lastOrderNumber]) : route('customer.summary'),
        'alpineCartQty' => 'totalQty',
    ])
</div>

<script>
function catalogApp(config) {
    return {
        hydrated: false,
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
            this.hydrated = true;
        },

        selectCategory(catId) {
            this.activeCategory = catId;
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
