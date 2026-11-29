@extends('layouts.customer')

@section('title', 'Meja ' . $table->table_number . ' — Katalog Menu | RestoHub')

@section('content')
<div
    x-data="catalogApp({
        menus: @js($menusPayload),
        tableNumber: @js($table->table_number),
        tableFloor: @js($table->floor),
        tableToken: @js($table->qr_token),
        lastOrderNumber: @js($lastOrderNumber)
    })"
    x-init="init()"
    class="flex flex-col flex-1"
>
    {{-- Top Sticky Header --}}
    <header class="sticky top-0 z-20 bg-white/95 backdrop-blur border-b border-slate-100 px-4 py-3.5">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-slate-100 border border-slate-200 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5 text-slate-800" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M5 10v8m14-8v8M7 6h10l1 4H6l1-4Z"/>
                    </svg>
                </div>
                <div>
                    <p class="text-[11px] font-bold tracking-wider uppercase text-slate-400">
                        MEJA {{ $table->table_number }} • {{ $table->floor }}
                    </p>
                    <h1 class="text-base font-bold text-slate-900 leading-tight">Menu Catalog</h1>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    Sesi Aktif
                </span>
            </div>
        </div>
    </header>

    <div class="px-4 pt-3 space-y-3">
        {{-- Table & Customer Name Card --}}
        <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-3.5">
            <div class="flex items-center justify-between text-xs text-slate-600 mb-2">
                <span class="font-semibold text-slate-900 flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-slate-700" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m6-2a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z"/>
                    </svg>
                    Meja {{ $table->table_number }} • Dine-in
                </span>
                <span class="text-slate-400">Kapasitas {{ $table->capacity }} Org</span>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 px-3 py-2 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2 flex-1 min-w-0">
                    <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z"/>
                    </svg>
                    <template x-if="!editingName">
                        <div class="text-xs text-slate-500 truncate">
                            Nama Pemesan:
                            <span class="font-semibold text-slate-900" x-text="customerName || 'Tamu Meja ' + tableNumber"></span>
                        </div>
                    </template>
                    <template x-if="editingName">
                        <input
                            type="text"
                            x-model="customerNameInput"
                            @keydown.enter="saveCustomerName()"
                            maxlength="60"
                            placeholder="Masukkan nama Anda..."
                            class="w-full text-xs font-medium text-slate-900 focus:outline-none border-b border-slate-400 pb-0.5"
                            x-ref="nameInput"
                        >
                    </template>
                </div>

                <button
                    type="button"
                    @click="editingName ? saveCustomerName() : startEditName()"
                    class="text-xs font-semibold px-2 py-1 rounded-lg hover:bg-slate-100 text-slate-600 cursor-pointer shrink-0"
                    x-text="editingName ? 'Simpan' : 'Ubah'"
                ></button>
            </div>
        </div>

        {{-- Search Bar --}}
        <div class="relative">
            <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35M17 11a6 6 0 1 1-12 0 6 6 0 0 1 12 0Z"/>
            </svg>
            <input
                type="text"
                x-model="searchQuery"
                placeholder="Cari makanan atau minuman..."
                class="w-full pl-10 pr-9 py-2.5 text-sm bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900 placeholder:text-slate-400"
            >
            <button
                type="button"
                x-show="searchQuery.length > 0"
                @click="searchQuery = ''"
                class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 text-xs font-bold cursor-pointer"
                x-cloak
            >✕</button>
        </div>

        {{-- Category Chips --}}
        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-1">
            <button
                type="button"
                @click="selectedCategory = 'all'"
                :class="selectedCategory === 'all'
                    ? 'bg-slate-900 text-white border-slate-900'
                    : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'"
                class="px-3.5 py-1.5 rounded-full text-xs font-semibold border whitespace-nowrap transition cursor-pointer"
            >
                Semua Menu
            </button>

            @foreach ($categories as $category)
                <button
                    type="button"
                    @click="selectedCategory = {{ $category->id }}"
                    :class="selectedCategory === {{ $category->id }}
                        ? 'bg-slate-900 text-white border-slate-900'
                        : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'"
                    class="px-3.5 py-1.5 rounded-full text-xs font-medium border whitespace-nowrap transition cursor-pointer"
                >
                    {{ $category->name }}
                </button>
            @endforeach
        </div>
    </div>

    {{-- Menu Cards Grid (1 col mobile, 2 cols tablet) --}}
    <main class="px-4 pt-3 pb-6">
        <template x-if="filteredMenus.length === 0">
            <div class="py-12 text-center border border-dashed border-slate-200 rounded-2xl">
                <p class="text-sm font-semibold text-slate-700">Menu tidak ditemukan</p>
                <p class="text-xs text-slate-400 mt-1">Coba kata kunci atau kategori lainnya.</p>
            </div>
        </template>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <template x-for="menu in filteredMenus" :key="menu.id">
                <div
                    :class="menu.is_available ? 'bg-white hover:border-slate-300' : 'bg-slate-50 opacity-65'"
                    class="rounded-2xl border border-slate-200 p-3 flex gap-3 items-stretch transition"
                >
                    {{-- Image / Placeholder --}}
                    <div class="w-22 h-22 rounded-xl bg-slate-100 border border-slate-200 shrink-0 overflow-hidden flex items-center justify-center">
                        <template x-if="menu.image_url">
                            <img :src="menu.image_url" :alt="menu.name" class="w-full h-full object-cover">
                        </template>
                        <template x-if="!menu.image_url">
                            <svg class="w-8 h-8 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8.25v-1.5m0 1.5c-1.355 0-2.697.056-4.024.166C6.845 8.51 6 9.473 6 10.608v2.513m6-4.871c1.355 0 2.697.056 4.024.166C17.155 8.51 18 9.473 18 10.608v2.513M15 8.25v-1.5m-6 1.5v-1.5m12 9.75-1.5.75a3.354 3.354 0 0 1-3 0 3.354 3.354 0 0 0-3 0 3.354 3.354 0 0 1-3 0 3.354 3.354 0 0 0-3 0 3.354 3.354 0 0 1-3 0L3 16.5m15-3.379a48.474 48.474 0 0 0-6-.371c-2.032 0-4.034.126-6 .371m12 0c.39.049.777.102 1.163.16 1.07.16 1.837 1.094 1.837 2.175v5.169c0 .621-.504 1.125-1.125 1.125H4.125A1.125 1.125 0 0 1 3 20.625v-5.17c0-1.08.768-2.014 1.837-2.174A47.78 47.78 0 0 1 6 13.12"/>
                            </svg>
                        </template>
                    </div>

                    {{-- Info & Action --}}
                    <div class="flex-1 min-w-0 flex flex-col justify-between">
                        <div>
                            <div class="flex items-start justify-between gap-2">
                                <h2 class="text-sm font-bold text-slate-900 leading-snug" x-text="menu.name"></h2>
                                <template x-if="menu.badge && menu.is_available">
                                    <span class="px-2 py-0.5 text-[10px] font-semibold rounded-md bg-slate-100 text-slate-700 border border-slate-200 shrink-0" x-text="menu.badge"></span>
                                </template>
                                <template x-if="!menu.is_available">
                                    <span class="px-2 py-0.5 text-[10px] font-semibold rounded-md bg-rose-100 text-rose-700 shrink-0">Habis</span>
                                </template>
                            </div>
                            <p class="text-xs text-slate-500 mt-1 line-clamp-2" x-text="menu.description"></p>
                        </div>

                        <div class="flex items-center justify-between mt-2.5 pt-1">
                            <span class="text-sm font-bold text-slate-900" x-text="formatRupiah(menu.base_price)"></span>

                            <template x-if="menu.is_available">
                                <div>
                                    <template x-if="menu.modifier_groups.length === 0 && getSimpleCartQty(menu.id) > 0">
                                        <div class="inline-flex items-center gap-2 border border-slate-200 rounded-lg px-1.5 py-0.5 bg-white">
                                            <button type="button" @click="decrementSimpleItem(menu.id)" class="w-6 h-6 rounded flex items-center justify-center text-slate-700 hover:bg-slate-100 font-bold cursor-pointer">−</button>
                                            <span class="text-xs font-bold text-slate-900 min-w-[16px] text-center" x-text="getSimpleCartQty(menu.id)"></span>
                                            <button type="button" @click="openMenuModal(menu)" class="w-6 h-6 rounded flex items-center justify-center text-slate-700 hover:bg-slate-100 font-bold cursor-pointer">+</button>
                                        </div>
                                    </template>
                                    <template x-if="menu.modifier_groups.length > 0 || getSimpleCartQty(menu.id) === 0">
                                        <button
                                            type="button"
                                            @click="openMenuModal(menu)"
                                            class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-900 hover:text-white hover:border-slate-900 text-xs font-semibold text-slate-800 transition cursor-pointer"
                                        >
                                            + Tambah
                                        </button>
                                    </template>
                                </div>
                            </template>

                            <template x-if="!menu.is_available">
                                <span class="px-3 py-1.5 rounded-lg bg-slate-200 text-slate-500 text-xs font-semibold cursor-not-allowed">
                                    Habis
                                </span>
                            </template>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </main>

    {{-- Floating Cart Bar (Wireframe Hal 1) --}}
    <div
        x-show="totalItems > 0"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-4"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-cloak
        class="fixed bottom-16 left-0 right-0 z-30 px-4 pointer-events-none"
    >
        <div class="max-w-md md:max-w-3xl mx-auto pointer-events-auto">
            <div class="bg-slate-900 text-white rounded-2xl p-3 shadow-xl flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-xl bg-white/10 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007Z"/>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <p class="text-sm font-bold truncate">
                            <span x-text="totalItems"></span> Item • <span x-text="formatRupiah(cartSubtotal)"></span>
                        </p>
                        <p class="text-[11px] text-slate-300 truncate">
                            Meja {{ $table->table_number }} • <span x-text="customerName || 'Tamu'"></span>
                        </p>
                    </div>
                </div>

                <a
                    href="{{ url('/checkout') }}"
                    class="px-3.5 py-2 rounded-xl bg-white text-slate-900 text-xs font-bold hover:bg-slate-100 transition shrink-0 flex items-center gap-1"
                >
                    Lihat Pesanan <span>→</span>
                </a>
            </div>
        </div>
    </div>

    {{-- Bottom Navigation Bar (Wireframe Hal 1) --}}
    <nav class="fixed bottom-0 left-0 right-0 z-20 bg-white border-t border-slate-200">
        <div class="max-w-md md:max-w-3xl mx-auto grid grid-cols-4 h-14 text-[11px]">
            <a href="{{ route('customer.catalog', ['token' => $table->qr_token]) }}" class="flex flex-col items-center justify-center text-slate-900 font-bold">
                <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25"/>
                </svg>
                Buku Menu
            </a>
            <a href="{{ url('/checkout') }}" class="flex flex-col items-center justify-center text-slate-500 hover:text-slate-900 relative">
                <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007Z"/>
                </svg>
                <span>Pesanan</span>
                <span x-show="totalItems > 0" x-text="totalItems" x-cloak class="absolute top-1.5 right-6 md:right-14 px-1.5 py-0.2 bg-slate-900 text-white text-[9px] font-bold rounded-full"></span>
            </a>
            <a
                :href="lastOrderNumber ? '/track/' + encodeURIComponent(lastOrderNumber) : '#'"
                @click="if (!lastOrderNumber) { $event.preventDefault(); alert('Belum ada pesanan aktif di Meja {{ $table->table_number }}. Silakan pesan menu terlebih dahulu.'); }"
                class="flex flex-col items-center justify-center text-slate-500 hover:text-slate-900"
            >
                <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
                </svg>
                Status Meja
            </a>
            <a href="{{ url('/checkout') }}" class="flex flex-col items-center justify-center text-slate-500 hover:text-slate-900">
                <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 14.25l6-6m4.5-3.493V21.75l-3.75-1.5-3.75 1.5-3.75-1.5-3.75 1.5V4.757c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0 1 11.186 0c1.1.128 1.907 1.077 1.907 2.185Z"/>
                </svg>
                Tagihan
            </a>
        </div>
    </nav>

    {{-- Bottom Sheet Modal: Item Customization (Wireframe Hal 2) --}}
    <div
        x-show="modalOpen"
        x-cloak
        class="fixed inset-0 z-50 flex items-end md:items-center justify-center"
    >
        {{-- Backdrop --}}
        <div
            x-show="modalOpen"
            x-transition.opacity
            @click="closeModal()"
            class="fixed inset-0 bg-slate-950/60 backdrop-blur-[2px]"
        ></div>

        {{-- Sheet Container --}}
        <div
            x-show="modalOpen"
            x-transition:enter="transition ease-out duration-250"
            x-transition:enter-start="translate-y-full md:translate-y-6 md:opacity-0"
            x-transition:enter-end="translate-y-0 md:opacity-100"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="translate-y-0 md:opacity-100"
            x-transition:leave-end="translate-y-full md:translate-y-6 md:opacity-0"
            class="relative w-full max-w-md md:max-w-lg bg-white rounded-t-3xl md:rounded-3xl shadow-2xl max-h-[90vh] flex flex-col overflow-hidden"
        >
            {{-- Drag indicator + Header --}}
            <div class="pt-3 pb-3 px-5 border-b border-slate-100 shrink-0">
                <div class="w-10 h-1 bg-slate-200 rounded-full mx-auto mb-3 md:hidden"></div>
                <div class="flex items-center justify-between">
                    <h3 class="text-xs font-bold tracking-wider uppercase text-slate-600">KUSTOMISASI MENU</h3>
                    <button
                        type="button"
                        @click="closeModal()"
                        class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 flex items-center justify-center text-slate-700 text-sm font-bold cursor-pointer"
                    >✕</button>
                </div>
            </div>

            {{-- Scrollable Body --}}
            <div class="p-5 overflow-y-auto space-y-5 flex-1" x-if="activeMenu">
                {{-- Selected Menu Summary --}}
                <div class="rounded-2xl bg-slate-50 border border-slate-200 p-3 flex gap-3 items-center">
                    <div class="w-16 h-16 rounded-xl bg-white border border-slate-200 shrink-0 overflow-hidden flex items-center justify-center">
                        <template x-if="activeMenu?.image_url">
                            <img :src="activeMenu.image_url" :alt="activeMenu.name" class="w-full h-full object-cover">
                        </template>
                        <template x-if="!activeMenu?.image_url">
                            <svg class="w-7 h-7 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8.25v-1.5m0 1.5c-1.355 0-2.697.056-4.024.166C6.845 8.51 6 9.473 6 10.608v2.513m6-4.871c1.355 0 2.697.056 4.024.166C17.155 8.51 18 9.473 18 10.608v2.513"/>
                            </svg>
                        </template>
                    </div>
                    <div>
                        <h4 class="font-bold text-sm text-slate-900" x-text="activeMenu?.name"></h4>
                        <p class="text-sm font-bold text-slate-900 mt-0.5" x-text="formatRupiah(activeMenu?.base_price || 0)"></p>
                        <p class="text-xs text-slate-500 mt-0.5 line-clamp-2" x-text="activeMenu?.description"></p>
                    </div>
                </div>

                {{-- Validation Alert --}}
                <div x-show="modalError" x-text="modalError" x-cloak class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs font-semibold text-rose-700"></div>

                {{-- Dynamic Modifier Groups --}}
                <template x-for="group in (activeMenu?.modifier_groups || [])" :key="group.id">
                    <div>
                        <div class="flex items-center justify-between mb-2.5">
                            <p class="text-sm font-bold text-slate-900">
                                <span x-text="group.name"></span>
                                <span x-show="group.is_required" class="text-rose-600 text-xs font-semibold">(Wajib)</span>
                            </p>
                            <span class="text-xs text-slate-500" x-text="group.max_selection === 1 ? 'Pilih 1' : 'Opsional (Maks ' + group.max_selection + ')'"></span>
                        </div>

                        {{-- Single Selection (Chips Grid) --}}
                        <template x-if="group.max_selection === 1">
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                <template x-for="opt in group.options" :key="opt.id">
                                    <button
                                        type="button"
                                        @click="selectSingleOption(group.id, opt)"
                                        :class="isOptionSelected(group.id, opt.id)
                                            ? 'bg-slate-900 text-white border-slate-900 shadow-sm'
                                            : 'bg-slate-50 text-slate-800 border-slate-200 hover:border-slate-400'"
                                        class="px-2.5 py-2.5 rounded-xl border text-center transition cursor-pointer"
                                    >
                                        <span class="block text-xs font-bold leading-tight" x-text="opt.name"></span>
                                        <span
                                            x-show="opt.extra_price > 0"
                                            class="block text-[10px] mt-0.5 opacity-80"
                                            x-text="'+' + formatRupiah(opt.extra_price)"
                                        ></span>
                                    </button>
                                </template>
                            </div>
                        </template>

                        {{-- Multiple Selection (Checkboxes List) --}}
                        <template x-if="group.max_selection > 1">
                            <div class="space-y-2">
                                <template x-for="opt in group.options" :key="opt.id">
                                    <button
                                        type="button"
                                        @click="toggleMultiOption(group.id, opt, group.max_selection)"
                                        :class="isOptionSelected(group.id, opt.id)
                                            ? 'bg-slate-900/5 border-slate-900'
                                            : 'bg-slate-50 border-slate-200 hover:border-slate-300'"
                                        class="w-full px-3.5 py-2.5 rounded-xl border flex items-center justify-between text-left transition cursor-pointer"
                                    >
                                        <div class="flex items-center gap-3">
                                            <span
                                                :class="isOptionSelected(group.id, opt.id) ? 'bg-slate-900 border-slate-900 text-white' : 'bg-white border-slate-300'"
                                                class="w-4 h-4 rounded border flex items-center justify-center text-[10px] font-bold"
                                            >
                                                <span x-show="isOptionSelected(group.id, opt.id)">✓</span>
                                            </span>
                                            <span class="text-xs font-semibold text-slate-800" x-text="opt.name"></span>
                                        </div>
                                        <span class="text-xs font-semibold text-slate-600" x-text="opt.extra_price > 0 ? '+' + formatRupiah(opt.extra_price) : 'Gratis'"></span>
                                    </button>
                                </template>
                            </div>
                        </template>
                    </div>
                </template>

                {{-- Kitchen Notes --}}
                <div>
                    <label class="block text-sm font-bold text-slate-900 mb-2">Catatan Khusus untuk Dapur</label>
                    <textarea
                        x-model="kitchenNotes"
                        maxlength="100"
                        rows="2"
                        placeholder="Catatan: Jangan pakai daun bawang"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900"
                    ></textarea>
                    <p class="text-[11px] text-slate-400 text-right mt-1">
                        <span x-text="kitchenNotes.length"></span>/100 karakter
                    </p>
                </div>
            </div>

            {{-- Bottom Action Bar --}}
            <div class="p-4 border-t border-slate-100 bg-white shrink-0 space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-700">Jumlah Pesanan</span>
                    <div class="inline-flex items-center gap-3">
                        <button
                            type="button"
                            @click="if (modalQty > 1) modalQty--"
                            class="w-8 h-8 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 font-bold text-slate-800 cursor-pointer"
                        >−</button>
                        <span class="text-sm font-bold text-slate-900 min-w-[20px] text-center" x-text="modalQty"></span>
                        <button
                            type="button"
                            @click="modalQty++"
                            class="w-8 h-8 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 font-bold text-slate-800 cursor-pointer"
                        >+</button>
                    </div>
                </div>

                <button
                    type="button"
                    @click="addToCart()"
                    class="w-full py-3.5 px-4 rounded-2xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-bold flex items-center justify-between shadow-lg cursor-pointer transition"
                >
                    <span>+ Masukkan Keranjang</span>
                    <span x-text="formatRupiah(modalItemTotal)"></span>
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function catalogApp(config) {
    return {
        menus: config.menus,
        tableNumber: config.tableNumber,
        tableFloor: config.tableFloor,
        tableToken: config.tableToken,
        lastOrderNumber: config.lastOrderNumber,

        searchQuery: '',
        selectedCategory: 'all',

        customerName: '',
        customerNameInput: '',
        editingName: false,

        cart: [],

        modalOpen: false,
        activeMenu: null,
        selectedOptions: {},
        kitchenNotes: '',
        modalQty: 1,
        modalError: '',

        get storageCartKey() {
            return 'restohub_cart_' + this.tableToken;
        },

        get storageNameKey() {
            return 'restohub_customer_' + this.tableToken;
        },

        init() {
            const savedName = localStorage.getItem(this.storageNameKey);
            this.customerName = savedName || ('Tamu Meja ' + this.tableNumber);

            try {
                const rawCart = localStorage.getItem(this.storageCartKey);
                this.cart = rawCart ? JSON.parse(rawCart) : [];
            } catch (e) {
                this.cart = [];
            }
        },

        saveCart() {
            localStorage.setItem(this.storageCartKey, JSON.stringify(this.cart));
        },

        startEditName() {
            this.customerNameInput = this.customerName === ('Tamu Meja ' + this.tableNumber) ? '' : this.customerName;
            this.editingName = true;
            this.$nextTick(() => this.$refs.nameInput?.focus());
        },

        saveCustomerName() {
            const cleaned = this.customerNameInput.trim();
            this.customerName = cleaned || ('Tamu Meja ' + this.tableNumber);
            localStorage.setItem(this.storageNameKey, this.customerName);
            this.editingName = false;
        },

        get filteredMenus() {
            const q = this.searchQuery.trim().toLowerCase();
            return this.menus.filter(menu => {
                const matchesCat = this.selectedCategory === 'all' || menu.category_id === this.selectedCategory;
                const matchesSearch = !q || menu.name.toLowerCase().includes(q) || (menu.description || '').toLowerCase().includes(q);
                return matchesCat && matchesSearch;
            });
        },

        get totalItems() {
            return this.cart.reduce((sum, item) => sum + item.quantity, 0);
        },

        get cartSubtotal() {
            return this.cart.reduce((sum, item) => sum + item.subtotal, 0);
        },

        getSimpleCartQty(menuId) {
            return this.cart
                .filter(item => item.menu_id === menuId && item.options.length === 0 && !item.kitchen_notes)
                .reduce((sum, item) => sum + item.quantity, 0);
        },

        decrementSimpleItem(menuId) {
            const idx = this.cart.findIndex(item => item.menu_id === menuId && item.options.length === 0 && !item.kitchen_notes);
            if (idx === -1) return;
            if (this.cart[idx].quantity > 1) {
                this.cart[idx].quantity--;
                this.cart[idx].subtotal = this.cart[idx].unit_price * this.cart[idx].quantity;
            } else {
                this.cart.splice(idx, 1);
            }
            this.saveCart();
        },

        openMenuModal(menu) {
            this.activeMenu = menu;
            this.selectedOptions = {};
            this.kitchenNotes = '';
            this.modalQty = 1;
            this.modalError = '';

            // Auto-preselect first option for required groups to match wireframe UX
            (menu.modifier_groups || []).forEach(group => {
                if (group.is_required && group.options.length > 0 && group.max_selection === 1) {
                    this.selectedOptions[group.id] = [group.options[0]];
                } else {
                    this.selectedOptions[group.id] = [];
                }
            });

            this.modalOpen = true;
        },

        closeModal() {
            this.modalOpen = false;
            this.modalError = '';
        },

        selectSingleOption(groupId, option) {
            this.selectedOptions[groupId] = [option];
            this.modalError = '';
        },

        toggleMultiOption(groupId, option, maxSelection) {
            const current = this.selectedOptions[groupId] || [];
            const existsIdx = current.findIndex(o => o.id === option.id);
            if (existsIdx >= 0) {
                current.splice(existsIdx, 1);
            } else {
                if (current.length >= maxSelection) {
                    this.modalError = 'Maksimal pilih ' + maxSelection + ' item pada kategori ini.';
                    return;
                }
                current.push(option);
            }
            this.selectedOptions[groupId] = [...current];
            this.modalError = '';
        },

        isOptionSelected(groupId, optionId) {
            const list = this.selectedOptions[groupId] || [];
            return list.some(o => o.id === optionId);
        },

        get modalUnitExtraPrice() {
            let extra = 0;
            Object.values(this.selectedOptions).forEach(opts => {
                opts.forEach(o => { extra += (o.extra_price || 0); });
            });
            return extra;
        },

        get modalItemTotal() {
            if (!this.activeMenu) return 0;
            return (this.activeMenu.base_price + this.modalUnitExtraPrice) * this.modalQty;
        },

        addToCart() {
            if (!this.activeMenu) return;

            for (const group of (this.activeMenu.modifier_groups || [])) {
                const chosen = this.selectedOptions[group.id] || [];
                if (group.is_required && chosen.length === 0) {
                    this.modalError = 'Silakan pilih "' + group.name + '" terlebih dahulu.';
                    return;
                }
            }

            const flatOptions = [];
            Object.values(this.selectedOptions).forEach(opts => {
                opts.forEach(o => flatOptions.push({
                    id: o.id,
                    name: o.name,
                    extra_price: o.extra_price
                }));
            });

            const unitPrice = this.activeMenu.base_price + this.modalUnitExtraPrice;
            const trimmedNotes = this.kitchenNotes.trim();
            const optionKey = flatOptions.map(o => o.id).sort((a, b) => a - b).join(',');

            const existingIdx = this.cart.findIndex(item =>
                item.menu_id === this.activeMenu.id &&
                item.option_key === optionKey &&
                item.kitchen_notes === trimmedNotes
            );

            if (existingIdx >= 0) {
                this.cart[existingIdx].quantity += this.modalQty;
                this.cart[existingIdx].subtotal = this.cart[existingIdx].unit_price * this.cart[existingIdx].quantity;
            } else {
                this.cart.push({
                    uid: Date.now() + '_' + Math.random().toString(36).slice(2, 7),
                    menu_id: this.activeMenu.id,
                    name: this.activeMenu.name,
                    base_price: this.activeMenu.base_price,
                    unit_price: unitPrice,
                    quantity: this.modalQty,
                    subtotal: unitPrice * this.modalQty,
                    options: flatOptions,
                    option_key: optionKey,
                    kitchen_notes: trimmedNotes
                });
            }

            this.saveCart();
            this.closeModal();
        },

        formatRupiah(value) {
            return 'Rp ' + Number(value || 0).toLocaleString('id-ID');
        }
    };
}
</script>
@endsection
