<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Layar Dapur KDS — RestoHub</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>[x-cloak] { display: none !important; }</style>
</head>
<body class="bg-zinc-950 text-zinc-100 min-h-screen flex flex-col antialiased">
<div x-data="kdsBoardApp()" x-init="init()" class="flex flex-col min-h-screen">
    <!-- Top Back-of-House Header -->
    <header class="bg-zinc-900 border-b border-zinc-800 px-4 lg:px-6 py-3 sticky top-0 z-30">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-orange-600 text-white flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.362 5.214A8.252 8.252 0 0 1 12 21 8.25 8.25 0 0 1 6.038 7.047 8.287 8.287 0 0 0 9 9.601a8.983 8.983 0 0 1 3.361-6.867 8.21 8.21 0 0 0 3 2.48Z" />
                    </svg>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h1 class="text-base lg:text-lg font-extrabold tracking-tight text-white">RestoHub Kitchen Display</h1>
                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-emerald-500/10 border border-emerald-500/30 text-[11px] font-semibold text-emerald-400">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            Live
                        </span>
                    </div>
                    <p class="text-xs text-zinc-400">Juru Masak: <span class="text-zinc-200 font-semibold">{{ auth()->user()->name }}</span></p>
                </div>
            </div>

            <!-- Live Production Metrics (No Money) -->
            <div class="flex flex-wrap items-center gap-2">
                <div class="px-3 py-1.5 rounded-xl bg-zinc-800 border border-zinc-700 text-xs">
                    <span class="text-zinc-400">Antrean</span>
                    <span class="ml-1.5 font-extrabold text-amber-400 tabular-nums" x-text="stats.waiting"></span>
                </div>
                <div class="px-3 py-1.5 rounded-xl bg-zinc-800 border border-zinc-700 text-xs">
                    <span class="text-zinc-400">Dimasak</span>
                    <span class="ml-1.5 font-extrabold text-orange-400 tabular-nums" x-text="stats.cooking"></span>
                </div>
                <div class="px-3 py-1.5 rounded-xl bg-zinc-800 border border-zinc-700 text-xs">
                    <span class="text-zinc-400">Siap Saji</span>
                    <span class="ml-1.5 font-extrabold text-emerald-400 tabular-nums" x-text="stats.ready"></span>
                </div>
                <div class="hidden sm:block px-3 py-1.5 rounded-xl bg-zinc-800 border border-zinc-700 text-xs">
                    <span class="text-zinc-400">Rata-rata</span>
                    <span class="ml-1.5 font-bold text-zinc-200 tabular-nums" x-text="stats.avg_time"></span>
                </div>
            </div>

            <!-- Controls -->
            <div class="flex items-center gap-2">
                <button
                    type="button"
                    @click="toggleSound()"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border text-xs font-semibold transition cursor-pointer"
                    :class="soundEnabled ? 'bg-orange-600/20 border-orange-500/40 text-orange-300' : 'bg-zinc-800 border-zinc-700 text-zinc-400'"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.114 5.636a9 9 0 0 1 0 12.728M16.463 8.288a5.25 5.25 0 0 1 0 7.424M6.75 8.25l4.72-4.72a.75.75 0 0 1 1.28.53v15.88a.75.75 0 0 1-1.28.53l-4.72-4.72H4.51c-.88 0-1.704-.507-1.938-1.354A9.009 9.009 0 0 1 2.25 12c0-.83.112-1.633.322-2.396C2.806 8.756 3.63 8.25 4.51 8.25H6.75Z" />
                    </svg>
                    <span x-text="soundEnabled ? 'Suara Aktif' : 'Suara Mati'"></span>
                </button>

                @if (auth()->user()->isAdmin() || auth()->user()->isCashier())
                    <a href="{{ route('pos.terminal') }}" class="px-3 py-2 rounded-xl bg-zinc-800 border border-zinc-700 text-xs font-semibold text-zinc-200 hover:bg-zinc-700 transition">
                        Kasir POS
                    </a>
                @endif
                @if (auth()->user()->isAdmin())
                    <a href="/admin" class="px-3 py-2 rounded-xl bg-zinc-800 border border-zinc-700 text-xs font-semibold text-zinc-200 hover:bg-zinc-700 transition">
                        Admin
                    </a>
                @endif

                <form method="POST" action="{{ route('filament.admin.auth.logout') }}">
                    @csrf
                    <button type="submit" class="px-3 py-2 rounded-xl bg-zinc-100 text-zinc-900 text-xs font-bold hover:bg-white transition cursor-pointer">
                        Keluar
                    </button>
                </form>
            </div>
        </div>

        <!-- All-Day Count Batch Production Strip -->
        <div x-show="allDayItems.length > 0" x-cloak class="mt-3 pt-2.5 border-t border-zinc-800 flex items-center gap-2 overflow-x-auto no-scrollbar">
            <span class="text-[11px] font-extrabold uppercase tracking-wider text-zinc-400 shrink-0 mr-1">Rekap Masak:</span>
            <template x-for="agg in allDayItems" :key="agg.name">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-zinc-800 border border-zinc-700 text-xs shrink-0">
                    <span class="font-extrabold text-orange-400 tabular-nums" x-text="agg.qty + 'x'"></span>
                    <span class="font-semibold text-zinc-200" x-text="agg.name"></span>
                </span>
            </template>
        </div>
    </header>

    <!-- 3-Column Production Board -->
    <main class="flex-1 p-4 lg:p-5 grid grid-cols-1 lg:grid-cols-3 gap-4 lg:gap-5 items-stretch">
        <!-- COLUMN 1: ANTREAN MASUK -->
        <section class="bg-zinc-900/70 border border-zinc-800 rounded-3xl p-3.5 space-y-3 lg:min-h-[calc(100vh-148px)] flex flex-col">
            <div class="flex items-center justify-between px-1">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-amber-400"></span>
                    <h2 class="text-sm font-extrabold text-white">Antrean Masuk</h2>
                </div>
                <span class="px-2 py-0.5 rounded-full bg-zinc-800 text-amber-300 text-xs font-bold tabular-nums" x-text="waitingOrders.length"></span>
            </div>

            <template x-if="waitingOrders.length === 0">
                <div class="py-12 text-center border border-dashed border-zinc-800 rounded-2xl">
                    <p class="text-xs font-semibold text-zinc-500">Belum ada antrean pesanan baru</p>
                </div>
            </template>

            <template x-for="order in waitingOrders" :key="order.id">
                <article class="bg-zinc-900 border border-zinc-700/80 rounded-2xl p-4 space-y-3 shadow-lg">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="px-2.5 py-1 rounded-lg bg-zinc-100 text-zinc-950 text-xs font-extrabold tracking-tight"
                                      x-text="order.order_type === 'dine_in' ? ('MEJA ' + (order.table_number || '-')) : ('BUNGKUS ' + (order.takeaway_number || ''))"></span>
                                <span class="text-xs font-bold text-zinc-300 tabular-nums" x-text="order.order_number"></span>
                            </div>
                            <p class="text-xs text-zinc-400 mt-1" x-text="order.customer_name + ' • ' + order.time_label"></p>
                        </div>

                        <div class="text-right shrink-0 space-y-1">
                            <span class="inline-block px-2 py-0.5 rounded-lg text-xs font-extrabold tabular-nums"
                                  :class="slaBadgeClass(order.sla_level)"
                                  x-text="order.elapsed_minutes + ' mnt'"></span>
                            <div>
                                <span class="inline-block px-1.5 py-0.5 rounded text-[10px] font-bold"
                                      :class="order.payment_status === 'paid' ? 'bg-emerald-500/15 text-emerald-400' : 'bg-amber-500/20 text-amber-300'"
                                      x-text="order.payment_status === 'paid' ? 'LUNAS' : 'BELUM BAYAR'"></span>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-2 border-t border-zinc-800 pt-3">
                        <template x-for="item in order.items" :key="item.id">
                            <div class="bg-zinc-950/60 border border-zinc-800 rounded-xl p-2.5">
                                <div class="text-sm font-extrabold text-white">
                                    <span class="text-orange-400 tabular-nums mr-1" x-text="item.quantity + 'x'"></span>
                                    <span x-text="item.menu_name"></span>
                                </div>
                                <template x-if="item.modifiers && item.modifiers.length > 0">
                                    <p class="text-xs text-zinc-400 mt-1" x-text="'+ ' + item.modifiers.join(', ')"></p>
                                </template>
                                <template x-if="item.kitchen_notes">
                                    <div class="mt-2 px-2.5 py-1.5 rounded-lg bg-amber-400 text-zinc-950 text-xs font-extrabold uppercase tracking-wide">
                                        Catatan: <span x-text="item.kitchen_notes"></span>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>

                    <div class="flex items-center gap-2 pt-1">
                        <button
                            type="button"
                            :disabled="bumpingId === order.id"
                            @click="bumpStatus(order.id, 'cooking')"
                            class="flex-1 py-3 rounded-xl bg-orange-600 text-white text-xs font-extrabold tracking-wide hover:bg-orange-500 transition duration-150 active:scale-[0.98] disabled:opacity-50 cursor-pointer"
                            x-text="bumpingId === order.id ? 'MEMPROSES...' : 'MULAI MASAK'"
                        ></button>
                        <a :href="order.print_url" target="_blank" class="px-3.5 py-3 rounded-xl bg-zinc-800 border border-zinc-700 text-zinc-300 text-xs font-bold hover:bg-zinc-700 transition active:scale-95">
                            Cetak
                        </a>
                    </div>
                </article>
            </template>
        </section>

        <!-- COLUMN 2: SEDANG DIMASAK -->
        <section class="bg-zinc-900/70 border border-zinc-800 rounded-3xl p-3.5 space-y-3 lg:min-h-[calc(100vh-148px)] flex flex-col">
            <div class="flex items-center justify-between px-1">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-orange-500"></span>
                    <h2 class="text-sm font-extrabold text-white">Sedang Dimasak</h2>
                </div>
                <span class="px-2 py-0.5 rounded-full bg-zinc-800 text-orange-300 text-xs font-bold tabular-nums" x-text="cookingOrders.length"></span>
            </div>

            <template x-if="cookingOrders.length === 0">
                <div class="py-12 text-center border border-dashed border-zinc-800 rounded-2xl">
                    <p class="text-xs font-semibold text-zinc-500">Tidak ada hidangan sedang dimasak</p>
                </div>
            </template>

            <template x-for="order in cookingOrders" :key="order.id">
                <article class="bg-zinc-900 border border-orange-500/40 rounded-2xl p-4 space-y-3 shadow-lg">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="px-2.5 py-1 rounded-lg bg-orange-600 text-white text-xs font-extrabold tracking-tight"
                                      x-text="order.order_type === 'dine_in' ? ('MEJA ' + (order.table_number || '-')) : ('BUNGKUS ' + (order.takeaway_number || ''))"></span>
                                <span class="text-xs font-bold text-zinc-300 tabular-nums" x-text="order.order_number"></span>
                            </div>
                            <p class="text-xs text-zinc-400 mt-1" x-text="order.customer_name + ' • ' + order.time_label"></p>
                        </div>

                        <span class="inline-block px-2 py-0.5 rounded-lg text-xs font-extrabold tabular-nums"
                              :class="slaBadgeClass(order.sla_level)"
                              x-text="order.elapsed_minutes + ' mnt'"></span>
                    </div>

                    <div class="space-y-2 border-t border-zinc-800 pt-3">
                        <template x-for="item in order.items" :key="item.id">
                            <div class="bg-zinc-950/60 border border-zinc-800 rounded-xl p-2.5">
                                <div class="text-sm font-extrabold text-white">
                                    <span class="text-orange-400 tabular-nums mr-1" x-text="item.quantity + 'x'"></span>
                                    <span x-text="item.menu_name"></span>
                                </div>
                                <template x-if="item.modifiers && item.modifiers.length > 0">
                                    <p class="text-xs text-zinc-400 mt-1" x-text="'+ ' + item.modifiers.join(', ')"></p>
                                </template>
                                <template x-if="item.kitchen_notes">
                                    <div class="mt-2 px-2.5 py-1.5 rounded-lg bg-amber-400 text-zinc-950 text-xs font-extrabold uppercase tracking-wide">
                                        Catatan: <span x-text="item.kitchen_notes"></span>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>

                    <div class="flex items-center gap-2 pt-1">
                        <button
                            type="button"
                            :disabled="bumpingId === order.id"
                            @click="bumpStatus(order.id, 'ready')"
                            class="flex-1 py-3 rounded-xl bg-emerald-600 text-white text-xs font-extrabold tracking-wide hover:bg-emerald-500 transition duration-150 active:scale-[0.98] disabled:opacity-50 cursor-pointer"
                            x-text="bumpingId === order.id ? 'MEMPROSES...' : 'SIAP SAJI'"
                        ></button>
                        <a :href="order.print_url" target="_blank" class="px-3.5 py-3 rounded-xl bg-zinc-800 border border-zinc-700 text-zinc-300 text-xs font-bold hover:bg-zinc-700 transition active:scale-95">
                            Cetak
                        </a>
                    </div>
                </article>
            </template>
        </section>

        <!-- COLUMN 3: SIAP SAJI / PANGGIL PRAMUSAJI -->
        <section class="bg-zinc-900/70 border border-zinc-800 rounded-3xl p-3.5 space-y-3 lg:min-h-[calc(100vh-148px)] flex flex-col">
            <div class="flex items-center justify-between px-1">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-400"></span>
                    <h2 class="text-sm font-extrabold text-white">Siap Saji (Runner)</h2>
                </div>
                <span class="px-2 py-0.5 rounded-full bg-zinc-800 text-emerald-300 text-xs font-bold tabular-nums" x-text="readyOrders.length"></span>
            </div>

            <template x-if="readyOrders.length === 0">
                <div class="py-12 text-center border border-dashed border-zinc-800 rounded-2xl">
                    <p class="text-xs font-semibold text-zinc-500">Belum ada hidangan menunggu diantar</p>
                </div>
            </template>

            <template x-for="order in readyOrders" :key="order.id">
                <article class="bg-zinc-900 border border-emerald-500/40 rounded-2xl p-4 space-y-3 shadow-lg">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="px-2.5 py-1 rounded-lg bg-emerald-500 text-zinc-950 text-xs font-extrabold tracking-tight"
                                      x-text="order.order_type === 'dine_in' ? ('MEJA ' + (order.table_number || '-')) : ('BUNGKUS ' + (order.takeaway_number || ''))"></span>
                                <span class="text-xs font-bold text-zinc-300 tabular-nums" x-text="order.order_number"></span>
                            </div>
                            <p class="text-xs text-zinc-400 mt-1" x-text="order.customer_name + ' • ' + order.time_label"></p>
                        </div>

                        <span class="px-2 py-0.5 rounded-lg bg-emerald-500/15 text-emerald-300 text-xs font-bold">SIAP ANTAR</span>
                    </div>

                    <div class="space-y-1.5 border-t border-zinc-800 pt-3">
                        <template x-for="item in order.items" :key="item.id">
                            <div class="text-sm font-bold text-zinc-200">
                                <span class="text-emerald-400 tabular-nums mr-1" x-text="item.quantity + 'x'"></span>
                                <span x-text="item.menu_name"></span>
                            </div>
                        </template>
                    </div>

                    <button
                        type="button"
                        :disabled="bumpingId === order.id"
                        @click="bumpStatus(order.id, 'completed')"
                        class="w-full py-3 rounded-xl bg-zinc-100 text-zinc-950 text-xs font-extrabold tracking-wide hover:bg-white transition duration-150 active:scale-[0.98] disabled:opacity-50 cursor-pointer"
                        x-text="bumpingId === order.id ? 'MENYELESAIKAN...' : 'SELESAI DIANTAR'"
                    ></button>
                </article>
            </template>
        </section>
    </main>
</div>

<script>
function kdsBoardApp() {
    const initial = @json($initialPayload);

    return {
        orders: initial.orders || [],
        allDayItems: initial.all_day_items || [],
        stats: initial.stats || {},
        soundEnabled: true,
        bumpingId: null,
        lastWaitingCount: (initial.stats?.waiting || 0),

        init() {
            setInterval(() => this.fetchOrders(), 8000);
        },

        get waitingOrders() {
            return this.orders.filter(o => o.order_status === 'pending' || o.order_status === 'received');
        },

        get cookingOrders() {
            return this.orders.filter(o => o.order_status === 'cooking');
        },

        get readyOrders() {
            return this.orders.filter(o => o.order_status === 'ready');
        },

        toggleSound() {
            this.soundEnabled = !this.soundEnabled;
            if (this.soundEnabled) this.playChime();
        },

        playChime() {
            if (!this.soundEnabled) return;
            try {
                const Ctx = window.AudioContext || window.webkitAudioContext;
                if (!Ctx) return;
                const ctx = new Ctx();
                [660, 880].forEach((freq, i) => {
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.type = 'sine';
                    osc.frequency.value = freq;
                    gain.gain.setValueAtTime(0.08, ctx.currentTime + i * 0.12);
                    gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + i * 0.12 + 0.25);
                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    osc.start(ctx.currentTime + i * 0.12);
                    osc.stop(ctx.currentTime + i * 0.12 + 0.25);
                });
            } catch (e) {}
        },

        async fetchOrders() {
            try {
                const res = await fetch('{{ route("api.kds.orders") }}', { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();
                const newWaiting = data.stats?.waiting || 0;
                if (newWaiting > this.lastWaitingCount) {
                    this.playChime();
                }
                this.lastWaitingCount = newWaiting;
                this.orders = data.orders || [];
                this.allDayItems = data.all_day_items || [];
                this.stats = data.stats || {};
            } catch (e) {}
        },

        async bumpStatus(orderId, action) {
            if (this.bumpingId === orderId) return;
            this.bumpingId = orderId;
            try {
                const res = await fetch('/kds/orders/' + orderId + '/status', {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({ action }),
                });
                if (res.ok) {
                    await this.fetchOrders();
                }
            } catch (e) {
            } finally {
                this.bumpingId = null;
            }
        },

        slaBadgeClass(level) {
            if (level === 'urgent') return 'bg-rose-600 text-white animate-pulse';
            if (level === 'warn') return 'bg-amber-500/20 text-amber-300 border border-amber-500/40';
            return 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/30';
        },
    };
}
</script>
</body>
</html>
