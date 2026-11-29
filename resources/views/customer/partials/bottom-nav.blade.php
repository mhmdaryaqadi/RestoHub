@props([
    'active' => 'catalog',
    'catalogUrl' => url('/order'),
    'summaryUrl' => route('customer.summary'),
    'trackingUrl' => route('customer.summary'),
    'alpineCartQty' => null,
])

<nav class="fixed bottom-0 left-0 right-0 z-30 bg-white/95 backdrop-blur-md border-t border-stone-200/90">
    <div class="max-w-md md:max-w-3xl mx-auto grid grid-cols-3 h-16 px-2 text-[11px]">
        {{-- Buku Menu --}}
        <a
            href="{{ $catalogUrl }}"
            data-rh-nav
            class="relative flex flex-col items-center justify-center gap-1 rounded-2xl mx-1 my-1.5 transition duration-150 active:scale-95 {{ $active === 'catalog' ? 'text-[#EA580C] font-bold bg-orange-50/70' : 'text-stone-500 hover:text-stone-900 font-medium' }}"
        >
            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="{{ $active === 'catalog' ? '2.1' : '1.8' }}" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25"/>
            </svg>
            <span class="leading-none whitespace-nowrap">Buku Menu</span>
        </a>

        {{-- Keranjang --}}
        <a
            href="{{ $summaryUrl }}"
            data-rh-nav
            class="relative flex flex-col items-center justify-center gap-1 rounded-2xl mx-1 my-1.5 transition duration-150 active:scale-95 {{ $active === 'summary' ? 'text-[#EA580C] font-bold bg-orange-50/70' : 'text-stone-500 hover:text-stone-900 font-medium' }}"
        >
            <div class="relative inline-flex items-center justify-center">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="{{ $active === 'summary' ? '2.1' : '1.8' }}" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007Z"/>
                </svg>
                @if ($alpineCartQty)
                    <span
                        x-show="{{ $alpineCartQty }} > 0"
                        x-cloak
                        x-text="{{ $alpineCartQty }}"
                        class="absolute -top-1.5 -right-2.5 min-w-[16px] h-4 px-1 rounded-full bg-[#EA580C] text-white text-[10px] font-extrabold leading-none flex items-center justify-center tabular-nums shadow-xs ring-2 ring-white"
                    ></span>
                @endif
            </div>
            <span class="leading-none whitespace-nowrap">Keranjang</span>
        </a>

        {{-- Status Order --}}
        <a
            href="{{ $trackingUrl }}"
            data-rh-nav
            class="relative flex flex-col items-center justify-center gap-1 rounded-2xl mx-1 my-1.5 transition duration-150 active:scale-95 {{ $active === 'tracking' ? 'text-[#EA580C] font-bold bg-orange-50/70' : 'text-stone-500 hover:text-stone-900 font-medium' }}"
        >
            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="{{ $active === 'tracking' ? '2.1' : '1.8' }}" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
            </svg>
            <span class="leading-none whitespace-nowrap">Status Order</span>
        </a>
    </div>
</nav>
