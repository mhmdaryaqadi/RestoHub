<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Kasir POS — RestoHub</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>[x-cloak] { display: none !important; }</style>
</head>
<body class="bg-slate-50 text-slate-900 min-h-screen flex flex-col antialiased">
<div
    x-data="posTerminalApp()"
    x-init="init()"
    @keydown.escape.window="modifierModalOpen = false; tableDrawerOpen = false"
    class="flex flex-col min-h-screen"
>
    <!-- Top Header -->
    <header class="bg-white border-b border-slate-200 px-4 lg:px-6 py-3 sticky top-0 z-30">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-[#EA580C] text-white flex items-center justify-center shadow-sm">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75" />
                    </svg>
                </div>
                <div>
                    <h1 class="text-base lg:text-lg font-extrabold tracking-tight text-slate-900">RestoHub Kasir POS</h1>
                    <p class="text-xs text-slate-500">Petugas: <span class="font-semibold text-slate-700">{{ auth()->user()->name }}</span></p>
                </div>
            </div>

            <!-- Live Stats Strip -->
            <div class="hidden xl:flex items-center gap-2">
                <div class="px-3 py-1.5 rounded-xl bg-slate-100 border border-slate-200 text-xs whitespace-nowrap">
                    <span class="text-slate-500">Omzet</span>
                    <span class="ml-1.5 font-bold text-slate-900 tabular-nums" x-text="formatRp(stats.today_revenue)"></span>
                </div>
                <div class="px-3 py-1.5 rounded-xl border text-xs whitespace-nowrap transition-colors duration-200"
                     :class="stats.unpaid_count > 0 ? 'bg-amber-50 border-amber-200 text-amber-800' : 'bg-slate-100 border-slate-200 text-slate-600'">
                    <span>Tagihan</span>
                    <span class="ml-1.5 font-extrabold tabular-nums" x-text="stats.unpaid_count"></span>
                </div>
                <div class="px-3 py-1.5 rounded-xl bg-slate-100 border border-slate-200 text-xs whitespace-nowrap">
                    <span class="text-slate-500">Meja Aktif</span>
                    <span class="ml-1.5 font-bold text-slate-900 tabular-nums" x-text="stats.occupied_tables + '/' + stats.total_tables"></span>
                </div>
                <div class="px-3 py-1.5 rounded-xl border text-xs whitespace-nowrap transition-colors duration-200"
                     :class="stats.ready_count > 0 ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-slate-100 border-slate-200 text-slate-600'">
                    <span>Siap Antar</span>
                    <span class="ml-1.5 font-extrabold tabular-nums" x-text="stats.ready_count"></span>
                </div>
            </div>

            <!-- Navigation Links -->
            <div class="flex items-center gap-2">
                <a href="{{ route('kds.board') }}" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                    <svg class="w-4 h-4 text-orange-600" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.362 5.214A8.252 8.252 0 0 1 12 21 8.25 8.25 0 0 1 6.038 7.047 8.287 8.287 0 0 0 9 9.601a8.983 8.983 0 0 1 3.361-6.867 8.21 8.21 0 0 0 3 2.48Z" />
                    </svg>
                    Layar Dapur
                </a>
                @if (auth()->user()->isAdmin())
                    <a href="/admin" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                        Admin
                    </a>
                @endif
                <form method="POST" action="{{ route('filament.admin.auth.logout') }}">
                    @csrf
                    <button type="submit" class="px-3 py-2 rounded-xl bg-slate-900 text-white text-xs font-semibold hover:bg-slate-800 transition cursor-pointer">
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    </header>

    <!-- Main Split Workspace -->
    <div class="flex-1 flex flex-col lg:flex-row min-h-0">
        <!-- Left Main Area -->
        <main class="flex-1 flex flex-col min-w-0 p-4 lg:p-5 overflow-y-auto rh-scroll">
            <!-- Workspace Mode Switcher -->
            <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                <div class="inline-flex p-1 rounded-2xl bg-slate-200/70">
                    <button
                        @click="mainTab = 'menu'"
                        class="px-4 py-2 rounded-xl text-xs font-bold transition cursor-pointer"
                        :class="mainTab === 'menu' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                    >Katalog Menu</button>
                    <button
                        @click="mainTab = 'tables'"
                        class="px-4 py-2 rounded-xl text-xs font-bold transition cursor-pointer flex items-center gap-1.5"
                        :class="mainTab === 'tables' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                    >
                        <span>Monitor Meja</span>
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] tabular-nums"
                              :class="stats.occupied_tables > 0 ? 'bg-orange-100 text-orange-700' : 'bg-slate-100 text-slate-500'"
                              x-text="stats.occupied_tables"></span>
                    </button>
                    <button
                        @click="mainTab = 'history'"
                        class="px-4 py-2 rounded-xl text-xs font-bold transition cursor-pointer"
                        :class="mainTab === 'history' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                    >Riwayat Order</button>
                </div>

                <!-- Search input when on Menu tab -->
                <div x-show="mainTab === 'menu'" class="relative w-full sm:w-64">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                    </svg>
                    <input
                        type="text"
                        x-model.trim="searchQuery"
                        placeholder="Cari menu cepat..."
                        class="w-full pl-9 pr-3 py-2 rounded-xl border border-slate-200 bg-white text-xs focus:outline-none focus:ring-2 focus:ring-orange-500/30 focus:border-orange-500"
                    >
                </div>
            </div>

            <!-- Toast / Success Receipt Banner -->
            <div x-show="toastMessage" x-cloak x-transition class="mb-4 p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2 text-emerald-900 text-xs font-semibold">
                    <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                    <span x-text="toastMessage"></span>
                </div>
                <div class="flex items-center gap-2">
                    <template x-if="lastReceiptUrl">
                        <a :href="lastReceiptUrl" target="_blank" class="px-3 py-1.5 rounded-lg bg-emerald-700 text-white text-xs font-semibold hover:bg-emerald-800">
                            Cetak Struk
                        </a>
                    </template>
                    <template x-if="lastKdsPrintUrl">
                        <a :href="lastKdsPrintUrl" target="_blank" class="px-3 py-1.5 rounded-lg bg-white border border-emerald-300 text-emerald-800 text-xs font-semibold hover:bg-emerald-100">
                            Tiket Dapur
                        </a>
                    </template>
                    <button @click="toastMessage = ''" class="text-emerald-700 hover:text-emerald-900 text-xs font-bold px-2 cursor-pointer">Tutup</button>
                </div>
            </div>

            <!-- TAB 1: MENU GRID -->
            <div
                x-show="mainTab === 'menu'"
                x-transition:enter="transition rh-spring duration-200 rh-gpu"
                x-transition:enter-start="opacity-0 translate-y-1.5"
                x-transition:enter-end="opacity-100 translate-y-0"
            >
                <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-3 mb-2">
                    <button
                        @click="selectedCategory = 'all'"
                        class="px-3.5 py-1.5 rounded-full text-xs font-semibold shrink-0 transition duration-150 active:scale-95 cursor-pointer"
                        :class="selectedCategory === 'all' ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-100'"
                    >Semua Menu</button>
                    @foreach ($categories as $cat)
                        <button
                            @click="selectedCategory = {{ $cat->id }}"
                            class="px-3.5 py-1.5 rounded-full text-xs font-semibold shrink-0 transition duration-150 active:scale-95 cursor-pointer"
                            :class="selectedCategory === {{ $cat->id }} ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-100'"
                        >{{ $cat->name }}</button>
                    @endforeach
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-3 items-stretch">
                    <template x-for="menu in filteredMenus" :key="menu.id">
                        <button
                            type="button"
                            @click="handleMenuClick(menu)"
                            :disabled="!menu.is_available"
                            class="h-full group text-left bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs hover:border-orange-400 hover:shadow-md transition duration-150 active:scale-[0.98] rh-gpu flex flex-col disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer"
                        >
                            <div class="relative h-28 w-full bg-slate-100 overflow-hidden shrink-0">
                                <template x-if="menu.image_url">
                                    <img
                                        :src="menu.image_url"
                                        :alt="menu.name"
                                        loading="lazy"
                                        decoding="async"
                                        class="w-full h-full object-cover group-hover:scale-105 transition duration-300 rh-gpu"
                                    >
                                </template>
                                <template x-if="!menu.image_url">
                                    <div class="w-full h-full flex items-center justify-center text-slate-300 text-xs font-semibold bg-slate-100">Tanpa Foto</div>
                                </template>
                                <template x-if="menu.badge">
                                    <span class="absolute top-2 left-2 px-2 py-0.5 rounded-full text-[10px] font-bold shadow-xs z-10"
                                          :class="menu.is_available ? 'bg-white/95 text-orange-700' : 'bg-slate-900 text-white'"
                                          x-text="menu.badge"></span>
                                </template>
                                <span
                                    class="absolute bottom-2 right-2 px-2 py-0.5 rounded-lg text-[10px] font-bold shadow-xs z-10 tabular-nums"
                                    :class="!menu.is_available || (menu.stock !== null && menu.stock <= 0) ? 'bg-rose-600 text-white' : (menu.stock !== null && menu.stock <= 10 ? 'bg-amber-400 text-slate-950' : 'bg-slate-900/80 text-white')"
                                    x-text="!menu.is_available || (menu.stock !== null && menu.stock <= 0) ? 'Habis' : (menu.stock === null ? 'Stok: ∞' : ('Stok: ' + menu.stock))"
                                ></span>
                            </div>
                            <div class="p-3 flex-1 w-full flex flex-col justify-between">
                                <div>
                                    <p class="text-[11px] font-medium text-slate-400" x-text="menu.category_name"></p>
                                    <h3 class="text-xs sm:text-sm font-bold text-slate-900 leading-snug line-clamp-2 min-h-[36px] mt-0.5" x-text="menu.name"></h3>
                                </div>
                                <div class="mt-auto pt-2 flex items-center justify-between gap-1">
                                    <span class="text-xs sm:text-sm font-extrabold text-[#EA580C] tabular-nums" x-text="formatRp(menu.base_price)"></span>
                                    <span x-show="menu.modifier_groups.length > 0 && menu.is_available" class="text-[10px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-semibold">Varian</span>
                                </div>
                            </div>
                        </button>
                    </template>
                </div>
            </div>

            <!-- TAB 2: FLOOR TABLE MAP -->
            <div
                x-show="mainTab === 'tables'"
                x-cloak
                x-transition:enter="transition rh-spring duration-200 rh-gpu"
                x-transition:enter-start="opacity-0 translate-y-1.5"
                x-transition:enter-end="opacity-100 translate-y-0"
                class="space-y-6"
            >
                <template x-for="floorName in uniqueFloors" :key="floorName">
                    <div>
                        <div class="flex items-center justify-between mb-3">
                            <h2 class="text-sm font-extrabold text-slate-800" x-text="floorName"></h2>
                            <span class="text-xs text-slate-500">Klik meja untuk melihat atau melunasi pesanan aktif</span>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3">
                            <template x-for="tbl in tablesByFloor(floorName)" :key="tbl.id">
                                <div
                                    @click="openTableDrawer(tbl)"
                                    class="rounded-2xl border p-4 cursor-pointer transition hover:shadow-md"
                                    :class="tbl.active_count > 0 ? 'bg-orange-50/70 border-orange-300' : 'bg-white border-slate-200'"
                                >
                                    <div class="flex items-center justify-between">
                                        <span class="text-lg font-extrabold text-slate-900 tabular-nums" x-text="'Meja ' + tbl.table_number"></span>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                              :class="tbl.unpaid_total > 0 ? 'bg-amber-500 text-white' : (tbl.active_count > 0 ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-600')"
                                              x-text="tbl.unpaid_total > 0 ? 'Tagihan' : (tbl.active_count > 0 ? 'Order Aktif' : 'Normal')"></span>
                                    </div>
                                    <p class="text-xs text-slate-500 mt-1" x-text="'Kapasitas ' + tbl.capacity + ' org'"></p>
                                    <div class="mt-3 pt-2.5 border-t" :class="tbl.active_count > 0 ? 'border-orange-200' : 'border-slate-100'">
                                        <template x-if="tbl.unpaid_total > 0">
                                            <div class="flex items-center justify-between text-xs">
                                                <span class="font-semibold text-amber-800">Belum Bayar</span>
                                                <span class="font-extrabold text-amber-900 tabular-nums" x-text="formatRp(tbl.unpaid_total)"></span>
                                            </div>
                                        </template>
                                        <template x-if="tbl.unpaid_total === 0 && tbl.active_count > 0">
                                            <p class="text-xs font-semibold text-emerald-700" x-text="tbl.active_count + ' order lunas aktif'"></p>
                                        </template>
                                        <template x-if="tbl.active_count === 0">
                                            <p class="text-xs text-slate-400">Tidak ada order aktif</p>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>
            </div>

            <!-- TAB 3: RECENT ORDER HISTORY -->
            <div
                x-show="mainTab === 'history'"
                x-cloak
                x-transition:enter="transition rh-spring duration-200 rh-gpu"
                x-transition:enter-start="opacity-0 translate-y-1.5"
                x-transition:enter-end="opacity-100 translate-y-0"
                class="bg-white rounded-2xl border border-slate-200 overflow-hidden"
            >
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-semibold">
                            <tr>
                                <th class="px-4 py-3">Order</th>
                                <th class="px-4 py-3">Layanan & Pelanggan</th>
                                <th class="px-4 py-3">Total</th>
                                <th class="px-4 py-3">Pembayaran</th>
                                <th class="px-4 py-3">Status Dapur</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <template x-for="ord in recentOrders" :key="ord.id">
                                <tr class="hover:bg-slate-50/70">
                                    <td class="px-4 py-3">
                                        <p class="font-bold text-slate-900 tabular-nums" x-text="ord.order_number"></p>
                                        <p class="text-[11px] text-slate-400 tabular-nums" x-text="ord.time_label + ' WIB'"></p>
                                    </td>
                                    <td class="px-4 py-3">
                                        <p class="font-semibold text-slate-800" x-text="ord.service_label"></p>
                                        <p class="text-[11px] text-slate-500" x-text="ord.customer_name"></p>
                                    </td>
                                    <td class="px-4 py-3 font-bold text-slate-900 tabular-nums" x-text="formatRp(ord.total_amount)"></td>
                                    <td class="px-4 py-3">
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold"
                                              :class="ord.payment_status === 'paid' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800'"
                                              x-text="ord.payment_status === 'paid' ? 'Lunas' : 'Belum Bayar'"></span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700" x-text="statusLabel(ord.order_status)"></span>
                                    </td>
                                    <td class="px-4 py-3 text-right space-x-1.5 whitespace-nowrap">
                                        <a :href="ord.receipt_url" target="_blank" class="inline-block px-2.5 py-1 rounded-lg bg-slate-900 text-white font-semibold hover:bg-slate-700">Struk</a>
                                        <a :href="ord.kds_print_url" target="_blank" class="inline-block px-2.5 py-1 rounded-lg border border-slate-200 text-slate-700 font-semibold hover:bg-slate-100">Dapur</a>
                                    </td>
                                </tr>
                            </template>
                            <tr x-show="recentOrders.length === 0">
                                <td colspan="6" class="px-4 py-8 text-center text-slate-400">Belum ada transaksi hari ini.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>

        <!-- Right Sidebar: Cart & Incoming QR/Cash Bills -->
        <aside class="w-full lg:w-[410px] bg-white border-t lg:border-t-0 lg:border-l border-slate-200 flex flex-col shrink-0">
            <!-- Sidebar Mode Tabs -->
            <div class="p-3 border-b border-slate-200 grid grid-cols-2 gap-2 bg-slate-50/70">
                <button
                    @click="sidebarTab = 'cart'"
                    class="py-2 px-3 rounded-xl text-xs font-bold transition cursor-pointer flex items-center justify-center gap-1.5"
                    :class="sidebarTab === 'cart' ? 'bg-slate-900 text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-700'"
                >
                    <span>Order Baru</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] tabular-nums"
                          :class="sidebarTab === 'cart' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-700'"
                          x-text="cartTotalQty"></span>
                </button>
                <button
                    @click="sidebarTab = 'bills'"
                    class="py-2 px-3 rounded-xl text-xs font-bold transition cursor-pointer flex items-center justify-center gap-1.5"
                    :class="sidebarTab === 'bills' ? 'bg-slate-900 text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-700'"
                >
                    <span>Tagihan Masuk</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] tabular-nums"
                          :class="unpaidBills.length > 0 ? 'bg-amber-500 text-white' : 'bg-slate-100 text-slate-500'"
                          x-text="unpaidBills.length"></span>
                </button>
            </div>

            <!-- SIDEBAR TAB A: CART & CHECKOUT -->
            <div
                x-show="sidebarTab === 'cart'"
                x-transition:enter="transition rh-spring duration-200 rh-gpu"
                x-transition:enter-start="opacity-0 translate-y-1"
                x-transition:enter-end="opacity-100 translate-y-0"
                class="flex-1 flex flex-col min-h-0"
            >
                <div class="p-4 border-b border-slate-100 space-y-3">
                    <div class="grid grid-cols-2 gap-2">
                        <button
                            type="button"
                            @click="orderType = 'dine_in'"
                            class="py-2 rounded-xl text-xs font-bold border transition cursor-pointer"
                            :class="orderType === 'dine_in' ? 'border-orange-500 bg-orange-50 text-orange-800' : 'border-slate-200 text-slate-600 hover:bg-slate-50'"
                        >Makan di Sini (Dine-In)</button>
                        <button
                            type="button"
                            @click="orderType = 'takeaway'"
                            class="py-2 rounded-xl text-xs font-bold border transition cursor-pointer"
                            :class="orderType === 'takeaway' ? 'border-orange-500 bg-orange-50 text-orange-800' : 'border-slate-200 text-slate-600 hover:bg-slate-50'"
                        >Bawa Pulang (Takeaway)</button>
                    </div>

                    <div class="space-y-2.5">
                        <div x-show="orderType === 'dine_in'" class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-500 mb-1">Meja / Penanda</label>
                                <select x-model="tableId" class="w-full rounded-xl border border-slate-200 px-2.5 py-2 text-xs font-semibold bg-white focus:outline-none focus:border-orange-500">
                                    <option value="">Pakai Penanda (McD)</option>
                                    <template x-for="t in tables" :key="t.id">
                                        <option :value="t.id" x-text="'Meja ' + t.table_number + ' (' + t.floor + ')'"></option>
                                    </template>
                                </select>
                            </div>
                            <div x-show="!tableId">
                                <label class="block text-[11px] font-semibold text-slate-500 mb-1">No. Penanda Meja</label>
                                <input type="text" x-model="markerNumber" placeholder="Mis. 12" class="w-full rounded-xl border border-orange-300 bg-orange-50/40 px-3 py-2 text-xs font-bold text-slate-900 focus:outline-none focus:border-orange-500">
                            </div>
                            <div x-show="tableId">
                                <label class="block text-[11px] font-semibold text-slate-500 mb-1">Nama Pelanggan</label>
                                <input type="text" x-model="customerName" placeholder="Pelanggan Umum" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:outline-none focus:border-orange-500">
                            </div>
                        </div>

                        <div x-show="orderType === 'takeaway' || (orderType === 'dine_in' && !tableId)">
                            <label class="block text-[11px] font-semibold text-slate-500 mb-1">Nama Pelanggan</label>
                            <input type="text" x-model="customerName" placeholder="Pelanggan Umum" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:outline-none focus:border-orange-500">
                        </div>
                    </div>
                </div>

                <!-- Cart Items List -->
                <div class="flex-1 overflow-y-auto p-4 space-y-2.5 rh-scroll max-h-[300px] lg:max-h-none">
                    <template x-if="cart.length === 0">
                        <div class="py-10 text-center">
                            <p class="text-xs font-semibold text-slate-400">Keranjang POS masih kosong</p>
                            <p class="text-[11px] text-slate-400 mt-1">Ketuk menu di sebelah kiri untuk menambahkan pesanan.</p>
                        </div>
                    </template>

                    <template x-for="(item, idx) in cart" :key="item.key">
                        <div class="p-3 rounded-xl border border-slate-200 bg-slate-50/50 space-y-1.5">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="text-xs font-bold text-slate-900" x-text="item.name"></p>
                                    <p x-show="item.modifiers_label" class="text-[11px] text-slate-500 mt-0.5" x-text="item.modifiers_label"></p>
                                    <p x-show="item.kitchen_notes" class="text-[11px] text-orange-700 font-medium mt-0.5" x-text="'Catatan: ' + item.kitchen_notes"></p>
                                </div>
                                <span class="text-xs font-bold text-slate-900 tabular-nums shrink-0" x-text="formatRp(item.unit_price * item.qty)"></span>
                            </div>
                            <div class="flex items-center justify-between pt-1">
                                <div class="inline-flex items-center gap-1 bg-white border border-slate-200 rounded-lg p-0.5">
                                    <button type="button" @click="updateCartQty(idx, -1)" class="w-6 h-6 rounded text-slate-700 hover:bg-slate-100 font-bold text-xs cursor-pointer">-</button>
                                    <span class="w-6 text-center text-xs font-bold tabular-nums" x-text="item.qty"></span>
                                    <button type="button" @click="updateCartQty(idx, 1)" class="w-6 h-6 rounded text-slate-700 hover:bg-slate-100 font-bold text-xs cursor-pointer">+</button>
                                </div>
                                <button type="button" @click="removeCartItem(idx)" class="text-[11px] font-semibold text-rose-600 hover:text-rose-800 cursor-pointer">Hapus</button>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Totals & Payment Calculator -->
                <div class="p-4 border-t border-slate-200 bg-slate-50 space-y-3">
                    <div class="space-y-1 text-xs">
                        <div class="flex justify-between text-slate-500">
                            <span>Subtotal</span>
                            <span class="font-semibold text-slate-800 tabular-nums" x-text="formatRp(cartSubtotal)"></span>
                        </div>
                        <div class="flex justify-between text-slate-500">
                            <span>PB1 Restoran (10%)</span>
                            <span class="font-semibold text-slate-800 tabular-nums" x-text="formatRp(cartTax)"></span>
                        </div>
                        <div class="flex justify-between text-base font-extrabold text-slate-900 pt-1 border-t border-slate-200">
                            <span>Total Tagihan</span>
                            <span class="text-[#EA580C] tabular-nums" x-text="formatRp(cartTotal)"></span>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <select x-model="paymentStatus" class="rounded-xl border border-slate-200 bg-white px-2.5 py-2 text-xs font-semibold focus:outline-none">
                            <option value="paid">Bayar Sekarang (Lunas)</option>
                            <option value="unpaid">Open Bill (Bayar Nanti)</option>
                        </select>
                        <select x-model="paymentMethod" :disabled="paymentStatus === 'unpaid'" class="rounded-xl border border-slate-200 bg-white px-2.5 py-2 text-xs font-semibold focus:outline-none disabled:opacity-50">
                            <option value="cash">Tunai (Cash)</option>
                            <option value="midtrans">QRIS / EDC Konter</option>
                        </select>
                    </div>

                    <!-- Cash Calculator -->
                    <div x-show="paymentStatus === 'paid' && paymentMethod === 'cash' && cartTotal > 0" class="p-3 rounded-xl bg-white border border-slate-200 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <label class="text-[11px] font-semibold text-slate-500">Uang Diterima</label>
                            <input type="number" x-model.number="cashReceived" class="w-32 text-right rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-bold tabular-nums focus:outline-none focus:border-orange-500" placeholder="0">
                        </div>
                        <div class="flex flex-wrap gap-1.5">
                            <button type="button" @click="cashReceived = cartTotal" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-[11px] font-semibold cursor-pointer">Uang Pas</button>
                            <button type="button" @click="cashReceived = 50000" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-[11px] font-semibold tabular-nums cursor-pointer">50.000</button>
                            <button type="button" @click="cashReceived = 100000" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-[11px] font-semibold tabular-nums cursor-pointer">100.000</button>
                        </div>
                        <div class="flex justify-between text-xs pt-1 border-t border-slate-100">
                            <span class="text-slate-500 font-semibold">Kembalian</span>
                            <span class="font-extrabold tabular-nums" :class="cashChange < 0 ? 'text-rose-600' : 'text-emerald-700'" x-text="cashChange < 0 ? ('Kurang ' + formatRp(Math.abs(cashChange))) : formatRp(cashChange)"></span>
                        </div>
                    </div>

                    <p x-show="checkoutError" x-text="checkoutError" class="text-xs font-semibold text-rose-600"></p>

                    <button
                        type="button"
                        @click="submitPosOrder()"
                        :disabled="cart.length === 0 || isSubmitting"
                        class="w-full py-3 rounded-xl bg-[#EA580C] text-white text-sm font-bold hover:bg-orange-700 transition disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer shadow-sm"
                    >
                        <span x-show="!isSubmitting" x-text="paymentStatus === 'paid' ? 'Simpan, Lunasi & Kirim ke Dapur' : 'Buat Open Bill & Kirim ke Dapur'"></span>
                        <span x-show="isSubmitting">Memproses Transaksi...</span>
                    </button>
                </div>
            </div>

            <!-- SIDEBAR TAB B: INCOMING UNPAID BILLS -->
            <div
                x-show="sidebarTab === 'bills'"
                x-cloak
                x-transition:enter="transition rh-spring duration-200 rh-gpu"
                x-transition:enter-start="opacity-0 translate-y-1"
                x-transition:enter-end="opacity-100 translate-y-0"
                class="flex-1 overflow-y-auto p-4 space-y-3 rh-scroll"
            >
                <template x-if="unpaidBills.length === 0">
                    <div class="py-12 text-center">
                        <p class="text-xs font-semibold text-slate-400">Tidak ada tagihan menunggu pembayaran</p>
                        <p class="text-[11px] text-slate-400 mt-1">Order QR pelanggan yang memilih "Bayar di Kasir" akan muncul otomatis di sini.</p>
                    </div>
                </template>

                <template x-for="bill in unpaidBills" :key="bill.id">
                    <div class="p-3.5 rounded-2xl border border-amber-200 bg-amber-50/50 space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="flex items-center gap-1.5">
                                    <span class="text-xs font-extrabold text-slate-900 tabular-nums" x-text="bill.order_number"></span>
                                    <span class="px-2 py-0.5 rounded-full bg-white border border-amber-200 text-[10px] font-bold text-amber-800"
                                          x-text="bill.service_label"></span>
                                </div>
                                <p class="text-xs font-semibold text-slate-700 mt-0.5" x-text="bill.customer_name + ' • ' + bill.time_label"></p>
                            </div>
                            <span class="text-sm font-extrabold text-slate-900 tabular-nums" x-text="formatRp(bill.total_amount)"></span>
                        </div>

                        <div class="space-y-1 text-[11px] text-slate-600 border-t border-amber-200/60 pt-2">
                            <template x-for="item in bill.items" :key="item.id">
                                <div class="flex justify-between gap-2">
                                    <span x-text="item.quantity + 'x ' + item.menu_name"></span>
                                    <span class="tabular-nums font-medium" x-text="formatRp(item.subtotal)"></span>
                                </div>
                            </template>
                        </div>

                        <div class="grid grid-cols-2 gap-2 pt-1">
                            <button
                                type="button"
                                @click="settleSingleOrder(bill.id, 'cash')"
                                class="py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700 transition cursor-pointer"
                            >Terima Tunai</button>
                            <button
                                type="button"
                                @click="settleSingleOrder(bill.id, 'midtrans')"
                                class="py-2 rounded-xl bg-slate-900 text-white text-xs font-bold hover:bg-slate-800 transition cursor-pointer"
                            >Lunas QRIS</button>
                        </div>
                    </div>
                </template>
            </div>
        </aside>
    </div>

    <!-- Modal 1: Modifier Picker for POS -->
    <div
        x-show="modifierModalOpen"
        x-cloak
        x-transition:enter="transition ease-out duration-200 rh-gpu"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150 rh-gpu"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-[2px] p-4"
    >
        <div
            x-show="modifierModalOpen"
            @click.outside="modifierModalOpen = false"
            x-transition:enter="transition rh-spring duration-250 rh-gpu"
            x-transition:enter-start="opacity-0 scale-95 translate-y-3"
            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
            x-transition:leave="transition ease-in duration-150 rh-gpu"
            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
            x-transition:leave-end="opacity-0 scale-95 translate-y-2"
            class="bg-white rounded-3xl w-full max-w-md shadow-2xl overflow-hidden flex flex-col max-h-[88vh]"
        >
            <div class="p-4 border-b border-slate-100 flex items-start justify-between gap-3">
                <div>
                    <h3 class="text-base font-extrabold text-slate-900" x-text="activeMenu?.name"></h3>
                    <p class="text-xs text-[#EA580C] font-bold tabular-nums mt-0.5" x-text="formatRp(activeMenu?.base_price || 0)"></p>
                </div>
                <button @click="modifierModalOpen = false" class="w-8 h-8 rounded-full bg-slate-100 text-slate-600 font-bold text-xs hover:bg-slate-200 cursor-pointer">X</button>
            </div>

            <div class="p-4 overflow-y-auto space-y-4 rh-scroll">
                <template x-for="group in (activeMenu?.modifier_groups || [])" :key="group.id">
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-bold text-slate-800" x-text="group.name"></span>
                            <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full"
                                  :class="group.is_required ? 'bg-orange-50 text-orange-700' : 'bg-slate-100 text-slate-500'"
                                  x-text="group.is_required ? 'Wajib Pilih 1' : ('Opsional maks ' + group.max_selection)"></span>
                        </div>
                        <div class="space-y-1.5">
                            <template x-for="opt in group.options" :key="opt.id">
                                <button
                                    type="button"
                                    :disabled="!opt.is_available"
                                    @click="toggleModifierOption(group, opt)"
                                    class="w-full px-3 py-2 rounded-xl border text-left text-xs flex items-center justify-between transition cursor-pointer disabled:opacity-40"
                                    :class="isOptionSelected(opt.id) ? 'border-orange-500 bg-orange-50 text-orange-900 font-bold' : 'border-slate-200 text-slate-700 hover:bg-slate-50'"
                                >
                                    <span x-text="opt.name"></span>
                                    <span class="tabular-nums text-[11px]" x-text="opt.extra_price > 0 ? ('+ ' + formatRp(opt.extra_price)) : 'Gratis'"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                </template>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Catatan Dapur (Opsional)</label>
                    <input type="text" x-model="modalNotes" placeholder="Contoh: Tanpa bawang / kuah dipisah" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:outline-none focus:border-orange-500">
                </div>
            </div>

            <div class="p-4 border-t border-slate-100 flex items-center justify-between gap-3 bg-slate-50">
                <div class="inline-flex items-center gap-2 bg-white border border-slate-200 rounded-xl p-1">
                    <button type="button" @click="modalQty = Math.max(1, modalQty - 1)" class="w-8 h-8 rounded-lg hover:bg-slate-100 font-bold text-sm cursor-pointer">-</button>
                    <span class="w-6 text-center text-sm font-extrabold tabular-nums" x-text="modalQty"></span>
                    <button type="button" @click="modalQty++" class="w-8 h-8 rounded-lg hover:bg-slate-100 font-bold text-sm cursor-pointer">+</button>
                </div>
                <button
                    type="button"
                    @click="confirmAddModalToCart()"
                    class="flex-1 py-2.5 px-4 rounded-xl bg-[#EA580C] text-white text-xs font-bold hover:bg-orange-700 transition cursor-pointer"
                >Tambahkan ke Keranjang</button>
            </div>
        </div>
    </div>

    <!-- Modal 2: Table Management Drawer -->
    <div
        x-show="tableDrawerOpen"
        x-cloak
        x-transition:enter="transition ease-out duration-200 rh-gpu"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150 rh-gpu"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-[2px] p-4"
    >
        <div
            x-show="tableDrawerOpen"
            @click.outside="tableDrawerOpen = false"
            x-transition:enter="transition rh-spring duration-250 rh-gpu"
            x-transition:enter-start="opacity-0 scale-95 translate-y-3"
            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
            x-transition:leave="transition ease-in duration-150 rh-gpu"
            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
            x-transition:leave-end="opacity-0 scale-95 translate-y-2"
            class="bg-white rounded-3xl w-full max-w-lg shadow-2xl overflow-hidden flex flex-col max-h-[88vh]"
        >
            <div class="p-4 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-extrabold text-slate-900" x-text="'Meja ' + (activeTable?.table_number || '')"></h3>
                    <p class="text-xs text-slate-500" x-text="(activeTable?.floor || '') + ' • Kapasitas ' + (activeTable?.capacity || 0) + ' org'"></p>
                </div>
                <button @click="tableDrawerOpen = false" class="w-8 h-8 rounded-full bg-slate-100 text-slate-600 font-bold text-xs hover:bg-slate-200 cursor-pointer">X</button>
            </div>

            <div class="p-4 overflow-y-auto space-y-3 rh-scroll">
                <template x-if="(activeTable?.orders || []).length === 0">
                    <p class="text-xs text-slate-500 text-center py-6">Tidak ada pesanan aktif di meja ini.</p>
                </template>
                <template x-for="ord in (activeTable?.orders || [])" :key="ord.id">
                    <div class="p-3 rounded-2xl border border-slate-200 space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-extrabold text-slate-900 tabular-nums" x-text="ord.order_number + ' • ' + ord.customer_name"></span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                  :class="ord.payment_status === 'paid' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800'"
                                  x-text="ord.payment_status === 'paid' ? 'Lunas' : 'Belum Bayar'"></span>
                        </div>
                        <div class="space-y-1 text-xs text-slate-600">
                            <template x-for="it in ord.items" :key="it.id">
                                <div class="flex justify-between">
                                    <span x-text="it.quantity + 'x ' + it.menu_name"></span>
                                    <span class="tabular-nums" x-text="formatRp(it.subtotal)"></span>
                                </div>
                            </template>
                        </div>
                        <div class="flex items-center justify-between pt-2 border-t border-slate-100 text-xs">
                            <span class="font-bold text-slate-900 tabular-nums" x-text="'Total: ' + formatRp(ord.total_amount)"></span>
                            <a :href="ord.receipt_url" target="_blank" class="text-orange-700 font-bold hover:underline">Cetak Struk</a>
                        </div>
                    </div>
                </template>
            </div>

            <div class="p-4 border-t border-slate-100 bg-slate-50 flex flex-wrap gap-2">
                <button
                    type="button"
                    @click="startOrderForTable(activeTable)"
                    class="px-3.5 py-2.5 rounded-xl bg-white border border-slate-300 text-slate-800 text-xs font-bold hover:bg-slate-100 cursor-pointer"
                >+ Order Meja Ini</button>

                <template x-if="(activeTable?.unpaid_total || 0) > 0">
                    <button
                        type="button"
                        @click="settleWholeTable(activeTable.id)"
                        class="flex-1 px-4 py-2.5 rounded-xl bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700 cursor-pointer tabular-nums"
                        x-text="'Lunasi Semua (' + formatRp(activeTable.unpaid_total) + ')'"
                    ></button>
                </template>

                <template x-if="(activeTable?.active_count || 0) > 0 && (activeTable?.unpaid_total || 0) === 0">
                    <button
                        type="button"
                        @click="releaseTableNow(activeTable.id)"
                        class="flex-1 px-4 py-2.5 rounded-xl bg-slate-900 text-white text-xs font-bold hover:bg-slate-800 cursor-pointer"
                    >Selesaikan Order Meja</button>
                </template>
            </div>
        </div>
    </div>
</div>

<script>
function posTerminalApp() {
    const initialState = @json($initialState);
    const catalogMenus = @json($menus);

    return {
        menus: catalogMenus,
        tables: initialState.tables || [],
        unpaidBills: initialState.unpaid_bills || [],
        recentOrders: initialState.recent_orders || [],
        stats: initialState.stats || {},

        mainTab: 'menu',
        sidebarTab: 'cart',
        selectedCategory: 'all',
        searchQuery: '',

        // POS Cart & Order Form
        orderType: 'dine_in',
        tableId: '',
        markerNumber: '',
        customerName: 'Pelanggan Umum',
        paymentStatus: 'paid',
        paymentMethod: 'cash',
        cashReceived: 0,
        cart: [],
        isSubmitting: false,
        checkoutError: '',
        toastMessage: '',
        lastReceiptUrl: '',
        lastKdsPrintUrl: '',

        // Modifier Modal
        modifierModalOpen: false,
        activeMenu: null,
        selectedOptionMap: {},
        modalNotes: '',
        modalQty: 1,

        // Table Drawer Modal
        tableDrawerOpen: false,
        activeTable: null,

        init() {
            setInterval(() => this.refreshState(), 8000);
        },

        async refreshState() {
            try {
                const res = await fetch('{{ route("api.pos.state") }}', { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();
                this.tables = data.tables || [];
                this.unpaidBills = data.unpaid_bills || [];
                this.recentOrders = data.recent_orders || [];
                this.stats = data.stats || {};
                if (data.menu_stocks && data.menu_availabilities) {
                    this.menus.forEach(m => {
                        if (Object.prototype.hasOwnProperty.call(data.menu_stocks, m.id)) {
                            m.stock = data.menu_stocks[m.id];
                        }
                        if (Object.prototype.hasOwnProperty.call(data.menu_availabilities, m.id)) {
                            m.is_available = Boolean(data.menu_availabilities[m.id]);
                        }
                    });
                }
                if (this.activeTable) {
                    const updated = this.tables.find(t => t.id === this.activeTable.id);
                    if (updated) this.activeTable = updated;
                }
            } catch (e) {}
        },

        get filteredMenus() {
            const q = this.searchQuery.toLowerCase();
            return this.menus.filter(m => {
                const catOk = this.selectedCategory === 'all' || m.category_id === this.selectedCategory;
                const queryOk = !q || m.name.toLowerCase().includes(q);
                return catOk && queryOk;
            });
        },

        get uniqueFloors() {
            return [...new Set(this.tables.map(t => t.floor))];
        },

        tablesByFloor(floorName) {
            return this.tables.filter(t => t.floor === floorName);
        },

        get cartTotalQty() {
            return this.cart.reduce((sum, item) => sum + item.qty, 0);
        },

        get cartSubtotal() {
            return this.cart.reduce((sum, item) => sum + (item.unit_price * item.qty), 0);
        },

        get cartTax() {
            return Math.round(this.cartSubtotal * 0.10);
        },

        get cartTotal() {
            return this.cartSubtotal + this.cartTax;
        },

        get cashChange() {
            return (Number(this.cashReceived) || 0) - this.cartTotal;
        },

        handleMenuClick(menu) {
            if (!menu.is_available) return;
            if (!menu.modifier_groups || menu.modifier_groups.length === 0) {
                this.addLineToCart(menu, [], '');
                this.sidebarTab = 'cart';
                return;
            }
            this.activeMenu = menu;
            this.selectedOptionMap = {};
            menu.modifier_groups.forEach(group => {
                this.selectedOptionMap[group.id] = [];
                if (group.is_required) {
                    const firstAvail = group.options.find(o => o.is_available);
                    if (firstAvail) this.selectedOptionMap[group.id] = [firstAvail];
                }
            });
            this.modalNotes = '';
            this.modalQty = 1;
            this.modifierModalOpen = true;
        },

        isOptionSelected(optionId) {
            return Object.values(this.selectedOptionMap).some(list => list.some(o => o.id === optionId));
        },

        toggleModifierOption(group, opt) {
            const current = this.selectedOptionMap[group.id] || [];
            const exists = current.some(o => o.id === opt.id);
            if (group.max_selection === 1) {
                this.selectedOptionMap[group.id] = [opt];
                return;
            }
            if (exists) {
                this.selectedOptionMap[group.id] = current.filter(o => o.id !== opt.id);
            } else if (current.length < group.max_selection) {
                this.selectedOptionMap[group.id] = [...current, opt];
            }
        },

        confirmAddModalToCart() {
            if (!this.activeMenu) return;
            const chosenOptions = Object.values(this.selectedOptionMap).flat();
            this.addLineToCart(this.activeMenu, chosenOptions, this.modalNotes, this.modalQty);
            this.modifierModalOpen = false;
            this.sidebarTab = 'cart';
        },

        addLineToCart(menu, chosenOptions, notes, qty = 1) {
            const optionIds = chosenOptions.map(o => o.id).sort((a, b) => a - b);
            const extraPrice = chosenOptions.reduce((sum, o) => sum + o.extra_price, 0);
            const key = menu.id + ':' + optionIds.join(',') + ':' + (notes || '').trim();
            const existing = this.cart.find(i => i.key === key);
            if (existing) {
                existing.qty += qty;
                return;
            }
            this.cart.push({
                key,
                menu_id: menu.id,
                name: menu.name,
                unit_price: menu.base_price + extraPrice,
                qty,
                option_ids: optionIds,
                modifiers_label: chosenOptions.map(o => o.name).join(', '),
                kitchen_notes: (notes || '').trim(),
            });
        },

        updateCartQty(idx, delta) {
            this.cart[idx].qty += delta;
            if (this.cart[idx].qty <= 0) this.cart.splice(idx, 1);
        },

        removeCartItem(idx) {
            this.cart.splice(idx, 1);
        },

        async submitPosOrder() {
            this.checkoutError = '';
            if (this.orderType === 'dine_in' && !this.tableId && !this.markerNumber.trim()) {
                this.checkoutError = 'Pilih nomor meja atau isi nomor penanda (ala McD).';
                return;
            }
            if (this.paymentStatus === 'paid' && this.paymentMethod === 'cash' && this.cashReceived > 0 && this.cashChange < 0) {
                this.checkoutError = 'Nominal uang tunai diterima kurang dari total tagihan.';
                return;
            }
            this.isSubmitting = true;
            try {
                const res = await fetch('{{ route("pos.orders.store") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({
                        order_type: this.orderType,
                        table_id: this.orderType === 'dine_in' && this.tableId ? Number(this.tableId) : null,
                        marker_number: this.orderType === 'dine_in' && !this.tableId ? this.markerNumber.trim() : null,
                        customer_name: this.customerName.trim() || 'Pelanggan Umum',
                        payment_method: this.paymentMethod,
                        payment_status: this.paymentStatus,
                        items: this.cart.map(i => ({
                            menu_id: i.menu_id,
                            quantity: i.qty,
                            option_ids: i.option_ids,
                            kitchen_notes: i.kitchen_notes || null,
                        })),
                    }),
                });
                const data = await res.json();
                if (!res.ok) {
                    this.checkoutError = data.message || 'Gagal memproses pesanan.';
                    return;
                }
                this.cart = [];
                this.cashReceived = 0;
                this.markerNumber = '';
                this.toastMessage = 'Order ' + data.order_number + ' berhasil dikirim ke dapur.';
                this.lastReceiptUrl = data.receipt_url || '';
                this.lastKdsPrintUrl = data.kds_print_url || '';
                await this.refreshState();
            } catch (e) {
                this.checkoutError = 'Koneksi ke server terganggu.';
            } finally {
                this.isSubmitting = false;
            }
        },

        async settleSingleOrder(orderId, method) {
            try {
                const res = await fetch('/pos/orders/' + orderId + '/settle', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({ payment_method: method }),
                });
                const data = await res.json();
                if (res.ok) {
                    this.toastMessage = 'Tagihan ' + data.order_number + ' lunas!';
                    this.lastReceiptUrl = data.receipt_url || '';
                    this.lastKdsPrintUrl = '';
                    await this.refreshState();
                }
            } catch (e) {}
        },

        openTableDrawer(tbl) {
            this.activeTable = tbl;
            this.tableDrawerOpen = true;
        },

        startOrderForTable(tbl) {
            if (!tbl) return;
            this.orderType = 'dine_in';
            this.tableId = tbl.id;
            this.tableDrawerOpen = false;
            this.mainTab = 'menu';
            this.sidebarTab = 'cart';
        },

        async settleWholeTable(tblId) {
            try {
                const res = await fetch('/pos/tables/' + tblId + '/settle', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({ payment_method: 'cash' }),
                });
                const data = await res.json();
                if (res.ok) {
                    this.toastMessage = data.settled_count + ' tagihan meja berhasil dilunasi.';
                    this.lastReceiptUrl = data.receipt_url || '';
                    await this.refreshState();
                }
            } catch (e) {}
        },

        async releaseTableNow(tblId) {
            try {
                const res = await fetch('/pos/tables/' + tblId + '/release', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                });
                const data = await res.json();
                if (res.ok) {
                    this.tableDrawerOpen = false;
                    this.toastMessage = data.message;
                    await this.refreshState();
                } else {
                    alert(data.message || 'Tidak bisa mengosongkan meja.');
                }
            } catch (e) {}
        },

        statusLabel(s) {
            return {
                pending: 'Menunggu Bayar',
                received: 'Masuk Dapur',
                cooking: 'Sedang Dimasak',
                ready: 'Siap Saji',
                completed: 'Selesai',
                cancelled: 'Batal',
            }[s] || s;
        },

        formatRp(n) {
            return 'Rp ' + Number(n || 0).toLocaleString('id-ID');
        },
    };
}
</script>
</body>
</html>
