<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>KDS Dapur & Kasir — RestoHub</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100 text-slate-900 antialiased">
<div
    x-data="kdsApp({
        initialPayload: @js($initialPayload),
        menus: @js($menus),
        tables: @js($tables),
        pollUrl: @js(route('api.kds.orders')),
        manualUrl: @js(route('kds.orders.manual')),
        csrfToken: @js(csrf_token())
    })"
    x-init="init()"
    class="min-h-screen flex"
>
    {{-- Left Sidebar (Desktop) --}}
    <aside class="hidden lg:flex w-56 bg-white border-r border-slate-200 flex-col justify-between shrink-0">
        <div>
            <div class="p-4 border-b border-slate-100 flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-slate-900 text-white flex items-center justify-center font-extrabold text-sm">R</div>
                <div>
                    <p class="text-sm font-extrabold text-slate-900 leading-tight">RestoHub</p>
                    <p class="text-[10px] font-bold tracking-wider uppercase text-slate-400">DAPUR & KASIR</p>
                </div>
            </div>

            <div class="p-3 space-y-1">
                <p class="px-2.5 py-1 text-[10px] font-bold tracking-wider uppercase text-slate-400">OPERASIONAL</p>
                <button
                    type="button"
                    @click="activeTab = 'kanban'"
                    :class="activeTab === 'kanban' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100'"
                    class="w-full px-3 py-2.5 rounded-xl text-xs font-bold flex items-center gap-2.5 cursor-pointer transition"
                >
                    <span>▦</span> Kanban Pesanan
                </button>
                <button
                    type="button"
                    @click="activeTab = 'tables'"
                    :class="activeTab === 'tables' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100'"
                    class="w-full px-3 py-2.5 rounded-xl text-xs font-bold flex items-center gap-2.5 cursor-pointer transition"
                >
                    <span>🪑</span> Daftar Meja
                </button>
                @if (auth()->user()->isAdmin())
                    <a
                        href="{{ url('/admin') }}"
                        class="w-full px-3 py-2.5 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100 flex items-center gap-2.5 transition"
                    >
                        <span>⚙</span> Panel Admin Filament
                    </a>
                @endif
            </div>
        </div>

        <div class="p-3 border-t border-slate-100">
            <div class="rounded-xl bg-slate-50 border border-slate-200 p-3">
                <p class="text-[10px] text-slate-400 font-semibold">POS Status</p>
                <p class="text-xs font-bold text-slate-800 flex items-center gap-1.5 mt-0.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    Online • Terminal #01
                </p>
            </div>
        </div>
    </aside>

    {{-- Main Workspace --}}
    <div class="flex-1 flex flex-col min-w-0">
        {{-- Top Bar --}}
        <header class="bg-white border-b border-slate-200 px-4 lg:px-6 py-3 flex flex-wrap items-center justify-between gap-3 sticky top-0 z-20">
            <div class="flex items-center gap-3">
                <div class="lg:hidden w-8 h-8 rounded-lg bg-slate-900 text-white flex items-center justify-center font-extrabold text-xs">R</div>
                <span class="px-3 py-1 rounded-full bg-slate-100 text-xs font-semibold text-slate-700" x-text="clockLabel"></span>
                <div class="flex lg:hidden gap-1">
                    <button type="button" @click="activeTab = 'kanban'" :class="activeTab === 'kanban' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700'" class="px-2.5 py-1 rounded-lg text-xs font-bold cursor-pointer">Kanban</button>
                    <button type="button" @click="activeTab = 'tables'" :class="activeTab === 'tables' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700'" class="px-2.5 py-1 rounded-lg text-xs font-bold cursor-pointer">Meja</button>
                </div>
            </div>

            <div class="flex-1 max-w-md hidden sm:block">
                <input
                    type="text"
                    x-model="searchQuery"
                    placeholder="Cari meja, no nota, nama pemesan, menu..."
                    class="w-full px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:outline-none focus:ring-2 focus:ring-slate-900"
                >
            </div>

            <div class="flex items-center gap-3">
                <div class="text-right hidden sm:block">
                    <p class="text-xs font-bold text-slate-900">{{ auth()->user()->name }}</p>
                    <p class="text-[10px] font-semibold uppercase text-slate-400">{{ auth()->user()->role }}</p>
                </div>
                <form method="POST" action="{{ url('/admin/logout') }}">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-100 cursor-pointer">
                        Keluar
                    </button>
                </form>
            </div>
        </header>

        {{-- TAB 1: KANBAN BOARD --}}
        <main x-show="activeTab === 'kanban'" class="p-4 lg:p-6 space-y-5 flex-1">
            {{-- Page Title & Actions --}}
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <p class="text-[11px] font-bold tracking-wider uppercase text-slate-400">OPERASIONAL DAPUR / LIVE ANTREAN KDS & POS</p>
                    <h1 class="text-xl lg:text-2xl font-extrabold text-slate-900">Manajemen Pesanan & Antrean Dapur</h1>
                    <p class="text-xs text-slate-500 mt-0.5">Sinkronisasi pesanan aktif real-time antara kasir POS, dapur (chef), dan pramusaji.</p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <button
                        type="button"
                        @click="fetchOrders()"
                        class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-xs font-bold text-slate-800 hover:bg-slate-50 flex items-center gap-1.5 cursor-pointer"
                    >
                        <span>↻</span> Segarkan (Auto <span x-text="countdown"></span>s)
                    </button>
                    <button
                        type="button"
                        @click="openManualModal()"
                        class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold flex items-center gap-1.5 shadow-sm cursor-pointer"
                    >
                        <span>⊕</span> + Tambah Pesanan Manual
                    </button>
                </div>
            </div>

            {{-- KPI Strip & Filters --}}
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div class="flex flex-wrap gap-2">
                    <span class="px-3 py-1.5 rounded-xl bg-white border border-slate-200 text-xs font-semibold text-slate-700">
                        ● Total Antrean: <strong class="text-slate-900" x-text="stats.total + ' Pesanan'"></strong>
                    </span>
                    <span class="px-3 py-1.5 rounded-xl bg-white border border-slate-200 text-xs font-semibold text-slate-700">
                        ⏳ Menunggu: <strong class="text-slate-900" x-text="stats.waiting"></strong>
                    </span>
                    <span class="px-3 py-1.5 rounded-xl bg-white border border-slate-200 text-xs font-semibold text-slate-700">
                        🔥 Diproses: <strong class="text-slate-900" x-text="stats.cooking"></strong>
                    </span>
                    <span class="px-3 py-1.5 rounded-xl bg-white border border-slate-200 text-xs font-semibold text-slate-700">
                        ✓ Siap Saji: <strong class="text-slate-900" x-text="stats.ready"></strong>
                    </span>
                </div>

                <div class="flex flex-wrap gap-2">
                    <select x-model="filterFloor" class="px-3 py-1.5 rounded-xl bg-white border border-slate-200 text-xs font-semibold text-slate-700">
                        <option value="all">Semua Meja (Lt 1 & Lt 2)</option>
                        <option value="Lt 1">Lantai 1</option>
                        <option value="Lt 2">Lantai 2</option>
                    </select>
                    <select x-model="filterType" class="px-3 py-1.5 rounded-xl bg-white border border-slate-200 text-xs font-semibold text-slate-700">
                        <option value="all">Semua Tipe Layanan</option>
                        <option value="dine_in">Dine-in</option>
                        <option value="takeaway">Takeaway / Bungkus</option>
                    </select>
                </div>
            </div>

            {{-- 3-Column Kanban Grid --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-start">
                {{-- COLUMN 1: PESANAN BARU --}}
                <section class="rounded-2xl bg-slate-200/60 border border-slate-200 p-3.5 space-y-3">
                    <div class="flex items-center justify-between px-1">
                        <h2 class="text-sm font-extrabold text-slate-900 flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-slate-900 animate-ping"></span>
                            Pesanan Baru
                        </h2>
                        <span class="px-2 py-0.5 rounded-full bg-white text-xs font-bold text-slate-700" x-text="colWaiting.length + ' Pesanan'"></span>
                    </div>

                    <template x-if="colWaiting.length === 0">
                        <div class="py-10 text-center bg-white/70 rounded-xl border border-dashed border-slate-300 text-xs text-slate-400">
                            Belum ada pesanan baru masuk
                        </div>
                    </template>

                    <template x-for="order in colWaiting" :key="order.id">
                        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs space-y-3">
                            <div class="flex items-center justify-between text-[11px] text-slate-500">
                                <span class="font-bold uppercase tracking-wide text-slate-700" x-text="order.order_type === 'dine_in' ? '● PESANAN MANDIRI QR' : '● PESANAN KASIR'"></span>
                                <span x-text="order.time_label + ' (' + order.elapsed_minutes + ' mnt)'"></span>
                            </div>

                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="px-2.5 py-1 rounded-lg bg-slate-900 text-white text-xs font-extrabold" x-text="order.order_type === 'dine_in' ? ('Meja ' + order.table_number) : ('Bungkus / ' + (order.takeaway_number || 'T'))"></span>
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-[11px] font-semibold text-slate-600" x-text="order.order_type === 'dine_in' ? 'Dine-in' : 'Takeaway'"></span>
                                </div>
                                <span class="text-xs font-bold text-slate-900" x-text="'#' + order.order_number"></span>
                            </div>

                            <div class="flex items-center justify-between text-xs pb-2 border-b border-slate-100">
                                <span class="text-slate-500">Pemesan: <strong class="text-slate-900" x-text="order.customer_name"></strong></span>
                                <span
                                    :class="order.payment_status === 'paid' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-700 border-amber-200'"
                                    class="px-2 py-0.5 rounded-full text-[11px] font-bold border"
                                    x-text="order.payment_status === 'paid' ? (order.payment_method.toUpperCase() + ' (Lunas)') : 'Bayar di Kasir'"
                                ></span>
                            </div>

                            <div class="space-y-2.5">
                                <template x-for="item in order.items" :key="item.id">
                                    <div class="space-y-1">
                                        <div class="flex justify-between text-xs">
                                            <span class="font-bold text-slate-900" x-text="item.quantity + 'x ' + item.menu_name"></span>
                                            <span class="text-slate-600 font-semibold" x-text="formatRupiah(item.subtotal)"></span>
                                        </div>
                                        <template x-if="item.modifiers.length > 0">
                                            <p class="text-[11px] text-slate-500" x-text="'• Varian: ' + item.modifiers.join(', ')"></p>
                                        </template>
                                        <template x-if="item.kitchen_notes">
                                            <div class="px-2.5 py-1.5 rounded-lg bg-amber-100 border border-amber-300 text-[11px] font-bold text-amber-950">
                                                ! Catatan Dapur: <span x-text="item.kitchen_notes"></span>
                                            </div>
                                        </template>
                                    </div>
                                </template>
                            </div>

                            <div class="pt-2 border-t border-slate-100 flex justify-between items-center">
                                <span class="text-xs text-slate-500 font-medium">Total Tagihan (Nett)</span>
                                <span class="text-sm font-extrabold text-slate-900" x-text="formatRupiah(order.total_amount)"></span>
                            </div>

                            <div class="grid grid-cols-2 gap-2 pt-1">
                                <template x-if="order.payment_status !== 'paid'">
                                    <button
                                        type="button"
                                        @click="transitionOrder(order.id, 'confirm_cash')"
                                        class="py-2 px-3 rounded-xl border border-slate-300 bg-slate-50 hover:bg-slate-100 text-xs font-bold text-slate-800 cursor-pointer"
                                    >
                                        Terima Kasir
                                    </button>
                                </template>
                                <template x-if="order.payment_status === 'paid'">
                                    <a
                                        :href="order.print_url"
                                        target="_blank"
                                        class="py-2 px-3 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 text-xs font-bold text-slate-700 text-center"
                                    >
                                        ⎙ Cetak Tiket
                                    </a>
                                </template>

                                <button
                                    type="button"
                                    @click="transitionOrder(order.id, 'cooking')"
                                    class="py-2 px-3 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold cursor-pointer"
                                >
                                    Terima & Masak →
                                </button>
                            </div>
                        </div>
                    </template>
                </section>

                {{-- COLUMN 2: SEDANG DIMASAK --}}
                <section class="rounded-2xl bg-slate-200/60 border border-slate-200 p-3.5 space-y-3">
                    <div class="flex items-center justify-between px-1">
                        <h2 class="text-sm font-extrabold text-slate-900 flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                            Sedang Dimasak
                        </h2>
                        <span class="px-2 py-0.5 rounded-full bg-white text-xs font-bold text-slate-700" x-text="colCooking.length + ' Pesanan'"></span>
                    </div>

                    <template x-if="colCooking.length === 0">
                        <div class="py-10 text-center bg-white/70 rounded-xl border border-dashed border-slate-300 text-xs text-slate-400">
                            Tidak ada hidangan yang sedang dimasak
                        </div>
                    </template>

                    <template x-for="order in colCooking" :key="order.id">
                        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs space-y-3">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <span class="px-2.5 py-1 rounded-lg bg-slate-100 border border-slate-200 text-slate-900 text-xs font-extrabold" x-text="order.order_type === 'dine_in' ? ('Meja ' + order.table_number) : ('Bungkus / ' + (order.takeaway_number || 'T'))"></span>
                                    <span class="text-[11px] font-semibold text-slate-500" x-text="order.floor"></span>
                                </div>
                                <div class="text-right">
                                    <p class="text-xs font-bold text-slate-900" x-text="'#' + order.order_number"></p>
                                    <p class="text-[10px] text-slate-400" x-text="order.time_label + ' / Est 15m'"></p>
                                </div>
                            </div>

                            <div>
                                <div class="flex justify-between text-[11px] text-slate-600 mb-1">
                                    <span>Proses Masak</span>
                                    <span class="font-bold" x-text="order.elapsed_minutes + ' mnt (' + order.progress_pct + '%)'"></span>
                                </div>
                                <div class="w-full h-1.5 rounded-full bg-slate-100 overflow-hidden">
                                    <div class="h-full bg-slate-900 rounded-full transition-all" :style="'width:' + order.progress_pct + '%'"></div>
                                </div>
                            </div>

                            <div class="flex items-center justify-between text-xs pb-2 border-b border-slate-100">
                                <span class="text-slate-500">Pemesan: <strong class="text-slate-900" x-text="order.customer_name"></strong></span>
                                <span class="font-bold text-slate-700" x-text="order.payment_status === 'paid' ? 'Lunas' : 'Belum Bayar'"></span>
                            </div>

                            <div class="space-y-2">
                                <template x-for="item in order.items" :key="item.id">
                                    <div>
                                        <div class="flex justify-between text-xs">
                                            <span class="font-bold text-slate-900" x-text="item.quantity + 'x ' + item.menu_name"></span>
                                            <span class="text-[11px] text-slate-500" x-text="item.modifiers.join(', ')"></span>
                                        </div>
                                        <template x-if="item.kitchen_notes">
                                            <p class="mt-1 px-2 py-1 rounded bg-amber-100 text-[11px] font-bold text-amber-950" x-text="'! ' + item.kitchen_notes"></p>
                                        </template>
                                    </div>
                                </template>
                            </div>

                            <div class="flex gap-2 pt-1">
                                <a :href="order.print_url" target="_blank" class="py-2 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-bold text-slate-700">⎙</a>
                                <button
                                    type="button"
                                    @click="transitionOrder(order.id, 'ready')"
                                    class="flex-1 py-2.5 px-3 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold cursor-pointer"
                                >
                                    ✓ Selesai Dimasak (Siap Saji)
                                </button>
                            </div>
                        </div>
                    </template>
                </section>

                {{-- COLUMN 3: SIAP DISAJIKAN --}}
                <section class="rounded-2xl bg-slate-200/60 border border-slate-200 p-3.5 space-y-3">
                    <div class="flex items-center justify-between px-1">
                        <h2 class="text-sm font-extrabold text-slate-900 flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                            Siap Disajikan
                        </h2>
                        <span class="px-2 py-0.5 rounded-full bg-white text-xs font-bold text-slate-700" x-text="colReady.length + ' Pesanan'"></span>
                    </div>

                    <template x-if="colReady.length === 0">
                        <div class="py-10 text-center bg-white/70 rounded-xl border border-dashed border-slate-300 text-xs text-slate-400">
                            Belum ada pesanan siap diantar
                        </div>
                    </template>

                    <template x-for="order in colReady" :key="order.id">
                        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-900 text-xs font-extrabold" x-text="order.order_type === 'dine_in' ? ('Meja ' + order.table_number) : ('Bungkus / ' + (order.takeaway_number || 'T'))"></span>
                                <span class="text-xs font-bold text-slate-900" x-text="'#' + order.order_number"></span>
                            </div>

                            <div class="px-3 py-2 rounded-xl bg-slate-100 text-xs font-bold text-slate-800">
                                <span x-text="order.order_type === 'dine_in' ? ('Siap Diantar ke Meja ' + order.table_number) : 'Menunggu Pengambilan di Kasir'"></span>
                            </div>

                            <div class="flex justify-between text-xs">
                                <span class="text-slate-500">Pemesan: <strong class="text-slate-900" x-text="order.customer_name"></strong></span>
                                <span class="font-bold text-slate-900" x-text="formatRupiah(order.total_amount) + ' (' + (order.payment_status === 'paid' ? 'Lunas' : 'Belum Bayar') + ')'"></span>
                            </div>

                            <p class="text-xs text-slate-600" x-text="'Ringkasan: ' + order.items.map(i => i.quantity + 'x ' + i.menu_name).join(', ')"></p>

                            <div class="flex gap-2">
                                <template x-if="order.payment_status !== 'paid'">
                                    <button
                                        type="button"
                                        @click="transitionOrder(order.id, 'confirm_cash')"
                                        class="py-2 px-3 rounded-xl border border-amber-300 bg-amber-50 text-xs font-bold text-amber-900 cursor-pointer"
                                    >
                                        Terima Kasir
                                    </button>
                                </template>
                                <button
                                    type="button"
                                    @click="transitionOrder(order.id, 'completed')"
                                    class="flex-1 py-2.5 px-3 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold cursor-pointer"
                                >
                                    ✓ Tandai Terkirim / Selesai
                                </button>
                            </div>
                        </div>
                    </template>

                    {{-- Kitchen Speed Widget (Wireframe Hal 5) --}}
                    <div class="bg-white rounded-2xl border border-slate-200 p-4 flex items-center justify-between">
                        <div>
                            <p class="text-[10px] font-bold tracking-wider uppercase text-slate-400">KECEPATAN DAPUR</p>
                            <p class="text-2xl font-extrabold text-slate-900 mt-0.5" x-text="stats.avg_time"></p>
                            <p class="text-[11px] text-slate-500">Target: &lt; 15 menit</p>
                        </div>
                        <div class="text-right">
                            <p class="text-[11px] text-slate-500">Selesai Hari Ini</p>
                            <span class="inline-block mt-1 px-2.5 py-1 rounded-lg bg-slate-100 text-xs font-bold text-slate-900" x-text="stats.completed_today + ' Pesanan'"></span>
                        </div>
                    </div>
                </section>
            </div>
        </main>

        {{-- TAB 2: DAFTAR MEJA LIVE --}}
        <main x-show="activeTab === 'tables'" x-cloak class="p-4 lg:p-6 space-y-4">
            <h1 class="text-xl font-extrabold text-slate-900">Monitoring Status Meja Restoran</h1>
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-3">
                <template x-for="tbl in liveTables" :key="tbl.id">
                    <div
                        :class="tbl.status === 'occupied' ? 'border-amber-300 bg-amber-50' : 'border-emerald-200 bg-white'"
                        class="rounded-2xl border p-4 space-y-1.5"
                    >
                        <div class="flex items-center justify-between">
                            <span class="text-base font-extrabold text-slate-900" x-text="'Meja ' + tbl.table_number"></span>
                            <span
                                :class="tbl.status === 'occupied' ? 'bg-amber-200 text-amber-900' : 'bg-emerald-100 text-emerald-700'"
                                class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase"
                                x-text="tbl.status === 'occupied' ? 'Terisi' : 'Kosong'"
                            ></span>
                        </div>
                        <p class="text-xs text-slate-500" x-text="tbl.floor + ' • ' + tbl.capacity + ' Kursi'"></p>
                    </div>
                </template>
            </div>
        </main>
    </div>

    {{-- Modal Tambah Pesanan Manual (Takeaway / Dine-in Kasir) --}}
    <div x-show="manualModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-slate-950/60" @click="manualModalOpen = false"></div>
        <div class="relative bg-white rounded-3xl w-full max-w-lg p-6 shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-extrabold text-slate-900">Tambah Pesanan Manual (Kasir / Takeaway)</h3>
                <button type="button" @click="manualModalOpen = false" class="w-8 h-8 rounded-full bg-slate-100 font-bold text-slate-700 cursor-pointer">✕</button>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Tipe Layanan</label>
                    <select x-model="manualForm.order_type" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                        <option value="takeaway">Takeaway / Bungkus</option>
                        <option value="dine_in">Dine-in (Meja)</option>
                    </select>
                </div>
                <div x-show="manualForm.order_type === 'dine_in'">
                    <label class="block text-xs font-bold text-slate-700 mb-1">Pilih Meja</label>
                    <select x-model="manualForm.table_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                        <option value="">-- Pilih Meja --</option>
                        @foreach ($tables as $tbl)
                            <option value="{{ $tbl->id }}">Meja {{ $tbl->table_number }} ({{ $tbl->floor }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nama Pemesan</label>
                    <input type="text" x-model="manualForm.customer_name" placeholder="Contoh: Siti" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Status Pembayaran</label>
                    <select x-model="manualForm.payment_status" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                        <option value="paid">Sudah Bayar (Lunas)</option>
                        <option value="unpaid">Belum Bayar</option>
                    </select>
                </div>
            </div>

            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <label class="text-xs font-bold text-slate-700">Daftar Menu</label>
                    <button type="button" @click="addManualRow()" class="text-xs font-bold text-slate-900 hover:underline cursor-pointer">+ Tambah Baris</button>
                </div>
                <template x-for="(row, idx) in manualForm.items" :key="idx">
                    <div class="flex gap-2 items-center">
                        <select x-model="row.menu_id" class="flex-1 rounded-xl border border-slate-300 px-2.5 py-2 text-xs">
                            @foreach ($menus as $m)
                                <option value="{{ $m->id }}">{{ $m->name }} (Rp {{ number_format($m->base_price, 0, ',', '.') }})</option>
                            @endforeach
                        </select>
                        <input type="number" min="1" max="50" x-model.number="row.quantity" class="w-16 rounded-xl border border-slate-300 px-2 py-2 text-xs text-center">
                        <input type="text" x-model="row.kitchen_notes" placeholder="Catatan..." maxlength="100" class="w-32 rounded-xl border border-slate-300 px-2.5 py-2 text-xs">
                        <button type="button" @click="if (manualForm.items.length > 1) manualForm.items.splice(idx, 1)" class="text-rose-600 font-bold px-1 cursor-pointer">✕</button>
                    </div>
                </template>
            </div>

            <div x-show="manualError" x-text="manualError" x-cloak class="p-2.5 rounded-xl bg-rose-50 text-xs font-semibold text-rose-700"></div>

            <button
                type="button"
                @click="submitManualOrder()"
                class="w-full py-3 rounded-2xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-bold cursor-pointer"
            >
                Kirim Pesanan ke Antrean Dapur
            </button>
        </div>
    </div>
</div>

<script>
function kdsApp(config) {
    return {
        orders: config.initialPayload.orders || [],
        stats: config.initialPayload.stats || { total: 0, waiting: 0, cooking: 0, ready: 0, avg_time: '0m 0s', completed_today: 0 },
        liveTables: config.initialPayload.tables || config.tables || [],
        menus: config.menus || [],
        pollUrl: config.pollUrl,
        manualUrl: config.manualUrl,
        csrfToken: config.csrfToken,

        activeTab: 'kanban',
        searchQuery: '',
        filterFloor: 'all',
        filterType: 'all',
        countdown: 10,
        clockLabel: '',

        manualModalOpen: false,
        manualError: '',
        manualForm: {
            order_type: 'takeaway',
            table_id: '',
            customer_name: '',
            payment_status: 'paid',
            items: []
        },

        init() {
            this.updateClock();
            setInterval(() => {
                this.updateClock();
                this.countdown--;
                if (this.countdown <= 0) {
                    this.countdown = 10;
                    this.fetchOrders();
                }
            }, 1000);
        },

        updateClock() {
            const now = new Date();
            const hh = String(now.getHours()).padStart(2, '0');
            const mm = String(now.getMinutes()).padStart(2, '0');
            this.clockLabel = `${hh}:${mm} WIB`;
        },

        async fetchOrders() {
            try {
                const res = await fetch(this.pollUrl, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();
                this.orders = data.orders || [];
                this.stats = data.stats || this.stats;
                this.liveTables = data.tables || this.liveTables;
                this.countdown = 10;
            } catch (e) {}
        },

        get filteredOrders() {
            const q = this.searchQuery.trim().toLowerCase();
            return this.orders.filter(o => {
                const matchFloor = this.filterFloor === 'all' || o.floor === this.filterFloor;
                const matchType = this.filterType === 'all' || o.order_type === this.filterType;
                const matchQuery = !q ||
                    o.order_number.toLowerCase().includes(q) ||
                    o.customer_name.toLowerCase().includes(q) ||
                    (o.table_number && ('meja ' + o.table_number).toLowerCase().includes(q)) ||
                    o.items.some(i => i.menu_name.toLowerCase().includes(q));
                return matchFloor && matchType && matchQuery;
            });
        },

        get colWaiting() {
            return this.filteredOrders.filter(o => o.order_status === 'pending' || o.order_status === 'received');
        },

        get colCooking() {
            return this.filteredOrders.filter(o => o.order_status === 'cooking');
        },

        get colReady() {
            return this.filteredOrders.filter(o => o.order_status === 'ready');
        },

        async transitionOrder(orderId, action) {
            const res = await fetch(`/kds/orders/${orderId}/status`, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': this.csrfToken
                },
                body: JSON.stringify({ action: action })
            });
            if (res.ok) {
                await this.fetchOrders();
            }
        },

        openManualModal() {
            this.manualError = '';
            this.manualForm = {
                order_type: 'takeaway',
                table_id: '',
                customer_name: '',
                payment_status: 'paid',
                items: [{ menu_id: this.menus[0]?.id || '', quantity: 1, kitchen_notes: '' }]
            };
            this.manualModalOpen = true;
        },

        addManualRow() {
            this.manualForm.items.push({ menu_id: this.menus[0]?.id || '', quantity: 1, kitchen_notes: '' });
        },

        async submitManualOrder() {
            this.manualError = '';
            if (!this.manualForm.customer_name.trim()) {
                this.manualError = 'Nama pemesan wajib diisi.';
                return;
            }
            const res = await fetch(this.manualUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': this.csrfToken
                },
                body: JSON.stringify(this.manualForm)
            });
            const data = await res.json();
            if (!res.ok) {
                this.manualError = data.message || 'Gagal menambah pesanan.';
                return;
            }
            this.manualModalOpen = false;
            await this.fetchOrders();
        },

        formatRupiah(value) {
            return 'Rp ' + Number(value || 0).toLocaleString('id-ID');
        }
    };
}
</script>
</body>
</html>
