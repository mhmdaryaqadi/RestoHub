<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'RestoHub — Self-Order')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>[x-cloak] { display: none !important; }</style>
</head>
<body class="bg-[#F3F0EA] text-stone-900 antialiased">
    {{-- Slim 60fps Top Navigation Bar + Symmetrical Skeleton Overlay during Slow Page Transitions --}}
    <div id="rh-nav-overlay" class="hidden fixed inset-0 z-50 pointer-events-none">
        <div class="fixed top-0 left-0 right-0 h-1 bg-orange-100 overflow-hidden z-50">
            <div class="h-full w-1/2 bg-[#EA580C] rh-nav-progress"></div>
        </div>
        <div class="max-w-md md:max-w-3xl mx-auto bg-[#FAF9F6]/92 backdrop-blur-xs min-h-screen border-x border-stone-200/70 p-4 pt-6 space-y-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl rh-skeleton"></div>
                    <div class="space-y-1.5">
                        <div class="w-24 h-3.5 rounded-lg rh-skeleton"></div>
                        <div class="w-32 h-2.5 rounded-lg rh-skeleton"></div>
                    </div>
                </div>
                <div class="w-20 h-7 rounded-full rh-skeleton"></div>
            </div>
            <div class="h-16 rounded-3xl rh-skeleton"></div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                <div class="bg-white rounded-3xl border border-stone-200/70 p-3 flex gap-3.5">
                    <div class="w-24 h-24 rounded-2xl rh-skeleton shrink-0"></div>
                    <div class="flex-1 space-y-2 py-1">
                        <div class="w-3/4 h-4 rounded-lg rh-skeleton"></div>
                        <div class="w-full h-3 rounded-lg rh-skeleton"></div>
                        <div class="w-1/2 h-3 rounded-lg rh-skeleton"></div>
                        <div class="flex justify-between items-center pt-2">
                            <div class="w-20 h-4 rounded-lg rh-skeleton"></div>
                            <div class="w-20 h-7 rounded-xl rh-skeleton"></div>
                        </div>
                    </div>
                </div>
                <div class="bg-white rounded-3xl border border-stone-200/70 p-3 flex gap-3.5">
                    <div class="w-24 h-24 rounded-2xl rh-skeleton shrink-0"></div>
                    <div class="flex-1 space-y-2 py-1">
                        <div class="w-2/3 h-4 rounded-lg rh-skeleton"></div>
                        <div class="w-full h-3 rounded-lg rh-skeleton"></div>
                        <div class="w-5/6 h-3 rounded-lg rh-skeleton"></div>
                        <div class="flex justify-between items-center pt-2">
                            <div class="w-20 h-4 rounded-lg rh-skeleton"></div>
                            <div class="w-20 h-7 rounded-xl rh-skeleton"></div>
                        </div>
                    </div>
                </div>
                <div class="bg-white rounded-3xl border border-stone-200/70 p-3 flex gap-3.5">
                    <div class="w-24 h-24 rounded-2xl rh-skeleton shrink-0"></div>
                    <div class="flex-1 space-y-2 py-1">
                        <div class="w-3/4 h-4 rounded-lg rh-skeleton"></div>
                        <div class="w-full h-3 rounded-lg rh-skeleton"></div>
                        <div class="w-1/2 h-3 rounded-lg rh-skeleton"></div>
                        <div class="flex justify-between items-center pt-2">
                            <div class="w-20 h-4 rounded-lg rh-skeleton"></div>
                            <div class="w-20 h-7 rounded-xl rh-skeleton"></div>
                        </div>
                    </div>
                </div>
                <div class="bg-white rounded-3xl border border-stone-200/70 p-3 flex gap-3.5">
                    <div class="w-24 h-24 rounded-2xl rh-skeleton shrink-0"></div>
                    <div class="flex-1 space-y-2 py-1">
                        <div class="w-2/3 h-4 rounded-lg rh-skeleton"></div>
                        <div class="w-full h-3 rounded-lg rh-skeleton"></div>
                        <div class="w-5/6 h-3 rounded-lg rh-skeleton"></div>
                        <div class="flex justify-between items-center pt-2">
                            <div class="w-20 h-4 rounded-lg rh-skeleton"></div>
                            <div class="w-20 h-7 rounded-xl rh-skeleton"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="max-w-md md:max-w-3xl mx-auto bg-[#FAF9F6] min-h-screen shadow-xl shadow-stone-900/5 border-x border-stone-200/70 flex flex-col relative pb-36">
        @yield('content')
    </div>

    <script>
        (function () {
            const overlay = document.getElementById('rh-nav-overlay');
            if (!overlay) return;

            document.addEventListener('click', function (e) {
                const link = e.target.closest('a[data-rh-nav]');
                if (!link || e.metaKey || e.ctrlKey || e.shiftKey || link.target === '_blank') return;
                const href = link.getAttribute('href');
                if (!href || href.startsWith('#') || href === window.location.href) return;
                overlay.classList.remove('hidden');
            });

            window.addEventListener('pageshow', function () {
                overlay.classList.add('hidden');
            });
        })();
    </script>
</body>
</html>
