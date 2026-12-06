<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — Rekap Keuangan</title>
    <script>
        (function () {
            try {
                const saved = localStorage.getItem('theme');
                const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                if (saved === 'dark' || (!saved && prefersDark)) {
                    document.documentElement.classList.add('dark');
                } else {
                    document.documentElement.classList.remove('dark');
                }
            } catch (e) {}
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans selection:bg-blue-100 selection:text-blue-900 dark:selection:bg-blue-900 dark:selection:text-blue-100">
    <div class="min-h-screen flex flex-col">
        @include('partials.navbar')

        <main class="flex-1 w-full max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8">
            @if (session('success'))
                <div
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    class="mb-6 flex items-center justify-between gap-3 rounded-2xl border border-emerald-200 bg-emerald-50/90 px-4 py-3 text-sm font-medium text-emerald-800 backdrop-blur-sm dark:border-emerald-800/70 dark:bg-emerald-950/70 dark:text-emerald-200"
                >
                    <span>{{ session('success') }}</span>
                    <button type="button" @click="show = false" class="text-emerald-600 hover:text-emerald-800 dark:text-emerald-300 cursor-pointer">&times;</button>
                </div>
            @endif

            @if (session('error'))
                <div
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    class="mb-6 flex items-center justify-between gap-3 rounded-2xl border border-rose-200 bg-rose-50/90 px-4 py-3 text-sm font-medium text-rose-800 backdrop-blur-sm dark:border-rose-800/70 dark:bg-rose-950/70 dark:text-rose-200"
                >
                    <span>{{ session('error') }}</span>
                    <button type="button" @click="show = false" class="text-rose-600 hover:text-rose-800 dark:text-rose-300 cursor-pointer">&times;</button>
                </div>
            @endif

            @yield('content')
        </main>

        <footer class="border-t border-blue-100/70 bg-white/50 backdrop-blur-sm transition-colors duration-200 dark:border-slate-800 dark:bg-slate-900/50">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-4 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-500 dark:text-slate-400">
                <span>Dashboard Rekap Keuangan Bulanan</span>
                <span>Periode Data: Juli – Desember 2026</span>
            </div>
        </footer>
    </div>

    @stack('scripts')
</body>
</html>
