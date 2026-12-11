@php
    $isHome = request()->routeIs('home');
    $isDashboard = request()->routeIs('dashboard');
    $isData = request()->routeIs('transactions.*', 'categories.*');
    $isAnalytics = request()->routeIs('analytics.*');
@endphp

<header
    x-data="{
        mobileOpen: false,
        dark: document.documentElement.classList.contains('dark'),
        switchTheme() {
            this.dark = window.toggleTheme();
        }
    }"
    @theme-changed.window="dark = $event.detail.dark"
    class="sticky top-0 z-40 glass-nav"
>
    <nav class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex h-16 items-center justify-between gap-4">
            {{-- Brand --}}
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 group">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-blue-600 text-white shadow-sm shadow-blue-600/30 transition-transform duration-200 group-hover:scale-105">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M5 6h14a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2zm9 6h3" />
                    </svg>
                </span>
                <div class="leading-tight">
                    <span class="block text-sm font-bold tracking-tight text-slate-900 dark:text-white">RekapKeuangan</span>
                    <span class="block text-[11px] font-medium text-blue-600 dark:text-blue-400">Ibnu Said &bull; UNPAM</span>
                </div>
            </a>

            {{-- Desktop Menu --}}
            <div class="hidden md:flex items-center gap-1.5">
                <a
                    href="{{ route('home') }}"
                    class="px-3.5 py-2 rounded-xl text-sm font-medium transition-all duration-200 {{ $isHome ? 'bg-blue-600 text-white shadow-sm shadow-blue-600/20' : 'text-slate-700 hover:bg-blue-50 hover:text-blue-700 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-blue-300' }}"
                >
                    Profil
                </a>

                <a
                    href="{{ route('dashboard') }}"
                    class="px-3.5 py-2 rounded-xl text-sm font-medium transition-all duration-200 {{ $isDashboard ? 'bg-blue-600 text-white shadow-sm shadow-blue-600/20' : 'text-slate-700 hover:bg-blue-50 hover:text-blue-700 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-blue-300' }}"
                >
                    Dashboard
                </a>

                {{-- Dropdown Data --}}
                <div
                    x-data="{ open: false }"
                    @pointerenter="if ($event.pointerType === 'mouse') open = true"
                    @pointerleave="if ($event.pointerType === 'mouse') open = false"
                    @click.outside="open = false"
                    class="relative"
                >
                    <button
                        type="button"
                        @click="open = !open"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-sm font-medium transition-all duration-200 cursor-pointer {{ $isData ? 'bg-blue-600 text-white shadow-sm shadow-blue-600/20' : 'text-slate-700 hover:bg-blue-50 hover:text-blue-700 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-blue-300' }}"
                    >
                        <span>Data</span>
                        <svg class="h-4 w-4 transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>

                    <div
                        x-cloak
                        x-show="open"
                        x-transition:enter="transition ease-out duration-150"
                        x-transition:enter-start="opacity-0 translate-y-1"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        x-transition:leave="transition ease-in duration-100"
                        x-transition:leave-start="opacity-100 translate-y-0"
                        x-transition:leave-end="opacity-0 translate-y-1"
                        class="absolute left-0 mt-2 w-48 rounded-2xl border border-blue-100 bg-white/95 p-1.5 shadow-lg shadow-blue-950/10 backdrop-blur-md dark:border-slate-700 dark:bg-slate-900/95 dark:shadow-slate-950/60"
                    >
                        <a
                            href="{{ route('transactions.index') }}"
                            class="block rounded-xl px-3.5 py-2 text-sm transition-colors duration-150 {{ request()->routeIs('transactions.*') ? 'bg-blue-50 font-semibold text-blue-700 dark:bg-blue-950/70 dark:text-blue-300' : 'text-slate-700 hover:bg-blue-50/70 hover:text-blue-700 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-blue-300' }}"
                        >
                            Transaksi
                        </a>
                        <a
                            href="{{ route('categories.index') }}"
                            class="block rounded-xl px-3.5 py-2 text-sm transition-colors duration-150 {{ request()->routeIs('categories.*') ? 'bg-blue-50 font-semibold text-blue-700 dark:bg-blue-950/70 dark:text-blue-300' : 'text-slate-700 hover:bg-blue-50/70 hover:text-blue-700 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-blue-300' }}"
                        >
                            Kategori
                        </a>
                    </div>
                </div>

                {{-- Dropdown Analisis --}}
                <div
                    x-data="{ open: false }"
                    @pointerenter="if ($event.pointerType === 'mouse') open = true"
                    @pointerleave="if ($event.pointerType === 'mouse') open = false"
                    @click.outside="open = false"
                    class="relative"
                >
                    <button
                        type="button"
                        @click="open = !open"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-sm font-medium transition-all duration-200 cursor-pointer {{ $isAnalytics ? 'bg-blue-600 text-white shadow-sm shadow-blue-600/20' : 'text-slate-700 hover:bg-blue-50 hover:text-blue-700 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-blue-300' }}"
                    >
                        <span>Analisis</span>
                        <svg class="h-4 w-4 transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>

                    <div
                        x-cloak
                        x-show="open"
                        x-transition:enter="transition ease-out duration-150"
                        x-transition:enter-start="opacity-0 translate-y-1"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        x-transition:leave="transition ease-in duration-100"
                        x-transition:leave-start="opacity-100 translate-y-0"
                        x-transition:leave-end="opacity-0 translate-y-1"
                        class="absolute right-0 mt-2 w-48 rounded-2xl border border-blue-100 bg-white/95 p-1.5 shadow-lg shadow-blue-950/10 backdrop-blur-md dark:border-slate-700 dark:bg-slate-900/95 dark:shadow-slate-950/60"
                    >
                        <a
                            href="{{ route('analytics.prediction') }}"
                            class="block rounded-xl px-3.5 py-2 text-sm transition-colors duration-150 {{ request()->routeIs('analytics.prediction') ? 'bg-blue-50 font-semibold text-blue-700 dark:bg-blue-950/70 dark:text-blue-300' : 'text-slate-700 hover:bg-blue-50/70 hover:text-blue-700 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-blue-300' }}"
                        >
                            Prediksi
                        </a>
                        <a
                            href="{{ route('analytics.optimization') }}"
                            class="block rounded-xl px-3.5 py-2 text-sm transition-colors duration-150 {{ request()->routeIs('analytics.optimization') ? 'bg-blue-50 font-semibold text-blue-700 dark:bg-blue-950/70 dark:text-blue-300' : 'text-slate-700 hover:bg-blue-50/70 hover:text-blue-700 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-blue-300' }}"
                        >
                            Optimasi
                        </a>
                        <a
                            href="{{ route('analytics.adaptive') }}"
                            class="block rounded-xl px-3.5 py-2 text-sm transition-colors duration-150 {{ request()->routeIs('analytics.adaptive') ? 'bg-blue-50 font-semibold text-blue-700 dark:bg-blue-950/70 dark:text-blue-300' : 'text-slate-700 hover:bg-blue-50/70 hover:text-blue-700 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-blue-300' }}"
                        >
                            Adaptability
                        </a>
                        <a
                            href="{{ route('analytics.decision') }}"
                            class="block rounded-xl px-3.5 py-2 text-sm transition-colors duration-150 {{ request()->routeIs('analytics.decision') ? 'bg-blue-50 font-semibold text-blue-700 dark:bg-blue-950/70 dark:text-blue-300' : 'text-slate-700 hover:bg-blue-50/70 hover:text-blue-700 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-blue-300' }}"
                        >
                            Keputusan
                        </a>
                    </div>
                </div>

                {{-- Toggle Tema + Status Login Pemilik --}}
                <div class="ml-2 pl-2 border-l border-blue-100 dark:border-slate-800 flex items-center gap-2">
                    <button
                        type="button"
                        @click="switchTheme()"
                        class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-blue-100 bg-white/80 text-slate-600 hover:bg-blue-50 hover:text-blue-600 transition-colors cursor-pointer dark:border-slate-700 dark:bg-slate-800 dark:text-amber-300 dark:hover:bg-slate-700"
                        :title="dark ? 'Ganti ke Mode Terang' : 'Ganti ke Mode Gelap'"
                        aria-label="Ganti tema tampilan"
                    >
                        <svg x-cloak x-show="dark" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                        </svg>
                        <svg x-show="!dark" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                        </svg>
                    </button>

                    @auth
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 border border-emerald-200/80 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800/70">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                            Pemilik
                        </span>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button
                                type="submit"
                                class="px-3 py-1.5 rounded-xl text-xs font-semibold text-slate-600 hover:bg-rose-50 hover:text-rose-700 transition-colors cursor-pointer dark:text-slate-300 dark:hover:bg-rose-950/60 dark:hover:text-rose-300"
                            >
                                Keluar
                            </button>
                        </form>
                    @else
                        <a
                            href="{{ route('login') }}"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold border border-blue-200 bg-blue-50/70 text-blue-700 hover:bg-blue-100 transition-colors dark:border-blue-800 dark:bg-blue-950/60 dark:text-blue-300 dark:hover:bg-blue-900/60"
                        >
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                            </svg>
                            <span>Login</span>
                        </a>
                    @endauth
                </div>
            </div>

            {{-- Mobile Controls (Theme Toggle + Hamburger) --}}
            <div class="flex md:hidden items-center gap-2">
                <button
                    type="button"
                    @click="switchTheme()"
                    class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-blue-100 bg-white/80 text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-amber-300 cursor-pointer"
                    aria-label="Ganti tema tampilan"
                >
                    <svg x-cloak x-show="dark" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                    <svg x-show="!dark" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                    </svg>
                </button>

                <button
                    type="button"
                    @click="mobileOpen = !mobileOpen"
                    class="inline-flex items-center justify-center rounded-xl p-2 text-slate-700 hover:bg-blue-50 hover:text-blue-700 transition-colors cursor-pointer dark:text-slate-200 dark:hover:bg-slate-800"
                    aria-label="Buka menu navigasi"
                >
                    <svg x-show="!mobileOpen" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                    <svg x-cloak x-show="mobileOpen" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>

        {{-- Mobile Menu Drawer --}}
        <div x-cloak x-show="mobileOpen" x-transition class="md:hidden pb-4 pt-2 space-y-1.5 border-t border-blue-100/70 dark:border-slate-800">
            <a
                href="{{ route('home') }}"
                class="block rounded-xl px-3.5 py-2.5 text-sm font-medium {{ $isHome ? 'bg-blue-600 text-white' : 'text-slate-700 hover:bg-blue-50 dark:text-slate-200 dark:hover:bg-slate-800' }}"
            >
                Profil
            </a>

            <a
                href="{{ route('dashboard') }}"
                class="block rounded-xl px-3.5 py-2.5 text-sm font-medium {{ $isDashboard ? 'bg-blue-600 text-white' : 'text-slate-700 hover:bg-blue-50 dark:text-slate-200 dark:hover:bg-slate-800' }}"
            >
                Dashboard
            </a>

            <div x-data="{ open: {{ $isData ? 'true' : 'false' }} }" class="rounded-xl bg-blue-50/40 dark:bg-slate-800/60">
                <button
                    type="button"
                    @click="open = !open"
                    class="w-full flex items-center justify-between px-3.5 py-2.5 text-sm font-medium text-slate-700 dark:text-slate-200 cursor-pointer"
                >
                    <span>Data</span>
                    <svg class="h-4 w-4 transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>
                <div x-show="open" x-transition class="px-2 pb-2 space-y-1">
                    <a href="{{ route('transactions.index') }}" class="block rounded-lg px-3 py-2 text-sm {{ request()->routeIs('transactions.*') ? 'bg-blue-600 text-white font-medium' : 'text-slate-600 hover:bg-blue-100/60 dark:text-slate-300 dark:hover:bg-slate-700/60' }}">
                        Transaksi
                    </a>
                    <a href="{{ route('categories.index') }}" class="block rounded-lg px-3 py-2 text-sm {{ request()->routeIs('categories.*') ? 'bg-blue-600 text-white font-medium' : 'text-slate-600 hover:bg-blue-100/60 dark:text-slate-300 dark:hover:bg-slate-700/60' }}">
                        Kategori
                    </a>
                </div>
            </div>

            <div x-data="{ open: {{ $isAnalytics ? 'true' : 'false' }} }" class="rounded-xl bg-blue-50/40 dark:bg-slate-800/60">
                <button
                    type="button"
                    @click="open = !open"
                    class="w-full flex items-center justify-between px-3.5 py-2.5 text-sm font-medium text-slate-700 dark:text-slate-200 cursor-pointer"
                >
                    <span>Analisis</span>
                    <svg class="h-4 w-4 transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>
                <div x-show="open" x-transition class="px-2 pb-2 space-y-1">
                    <a href="{{ route('analytics.prediction') }}" class="block rounded-lg px-3 py-2 text-sm {{ request()->routeIs('analytics.prediction') ? 'bg-blue-600 text-white font-medium' : 'text-slate-600 hover:bg-blue-100/60 dark:text-slate-300 dark:hover:bg-slate-700/60' }}">
                        Prediksi
                    </a>
                    <a href="{{ route('analytics.optimization') }}" class="block rounded-lg px-3 py-2 text-sm {{ request()->routeIs('analytics.optimization') ? 'bg-blue-600 text-white font-medium' : 'text-slate-600 hover:bg-blue-100/60 dark:text-slate-300 dark:hover:bg-slate-700/60' }}">
                        Optimasi
                    </a>
                    <a href="{{ route('analytics.adaptive') }}" class="block rounded-lg px-3 py-2 text-sm {{ request()->routeIs('analytics.adaptive') ? 'bg-blue-600 text-white font-medium' : 'text-slate-600 hover:bg-blue-100/60 dark:text-slate-300 dark:hover:bg-slate-700/60' }}">
                        Adaptability
                    </a>
                    <a href="{{ route('analytics.decision') }}" class="block rounded-lg px-3 py-2 text-sm {{ request()->routeIs('analytics.decision') ? 'bg-blue-600 text-white font-medium' : 'text-slate-600 hover:bg-blue-100/60 dark:text-slate-300 dark:hover:bg-slate-700/60' }}">
                        Keputusan
                    </a>
                </div>
            </div>

            <div class="pt-2 border-t border-blue-100/70 dark:border-slate-800">
                @auth
                    <div class="flex items-center justify-between px-3.5 py-2">
                        <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700 dark:text-emerald-300">
                            <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                            Mode Pemilik ({{ auth()->user()->name }})
                        </span>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="rounded-lg bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 dark:bg-rose-950/60 dark:text-rose-300 cursor-pointer">
                                Keluar
                            </button>
                        </form>
                    </div>
                @else
                    <a
                        href="{{ route('login') }}"
                        class="block rounded-xl px-3.5 py-2.5 text-center text-sm font-semibold border border-blue-200 bg-blue-50/80 text-blue-700 dark:border-blue-800 dark:bg-blue-950/60 dark:text-blue-300"
                    >
                        Login Pemilik
                    </a>
                @endauth
            </div>
        </div>
    </nav>
</header>
