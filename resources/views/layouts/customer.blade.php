<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'RestoHub — Self-Order')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100 text-slate-900 antialiased selection:bg-slate-900 selection:text-white">
    <div class="max-w-md md:max-w-3xl mx-auto bg-white min-h-screen shadow-sm border-x border-slate-200 flex flex-col relative pb-36">
        @yield('content')
    </div>
</body>
</html>
