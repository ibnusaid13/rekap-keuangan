@php
    $isHome = request()->routeIs('home');
    $isDashboard = request()->routeIs('dashboard');
    $isData = request()->routeIs('transactions.*', 'categories.*');
    $isAnalytics = request()->routeIs('analytics.*');
@endphp

<header x-data="{ mobileOpen: false }" class="sticky top-0 z-40 glass-nav">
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
                    <span class="block text-sm font-bold tracking-tight text-slate-900">RekapKeuangan</span>
                    <span class="block text-[11px] font-medium text-blue-600">Ibnu Said &bull; UNPAM</span>
                </div>
            </a>

            {{-- Desktop Menu --}}
            <div class="hidden md:flex items-center gap-1.5">
                <a
                    href="{{ route('home') }}"
                    class="px-3.5 py-2 rounded-xl text-sm font-medium transition-all duration-200 {{ $isHome ? 'bg-blue-600 text-white shadow-sm shadow-blue-600/20' : 'text-slate-700 hover:bg-blue-50 hover:text-blue-700' }}"
                >
                    Profil
                </a>

                <a
                    href="{{ route('dashboard') }}"
                    class="px-3.5 py-2 rounded-xl text-sm font-medium transition-all duration-200 {{ $isDashboard ? 'bg-blue-600 text-white shadow-sm shadow-blue-600/20' : 'text-slate-700 hover:bg-blue-50 hover:text-blue-700' }}"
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
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-sm font-medium transition-all duration-200 cursor-pointer {{ $isData ? 'bg-blue-600 text-white shadow-sm shadow-blue-600/20' : 'text-slate-700 hover:bg-blue-50 hover:text-blue-700' }}"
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
                        class="absolute left-0 mt-2 w-48 rounded-2xl border border-blue-100 bg-white/95 p-1.5 shadow-lg shadow-blue-950/10 backdrop-blur-md"
                    >
                        <a
                            href="{{ route('transactions.index') }}"
                            class="block rounded-xl px-3.5 py-2 text-sm transition-colors duration-150 {{ request()->routeIs('transactions.*') ? 'bg-blue-50 font-semibold text-blue-700' : 'text-slate-700 hover:bg-blue-50/70 hover:text-blue-700' }}"
                        >
                            Transaksi
                        </a>
                        <a
                            href="{{ route('categories.index') }}"
                            class="block rounded-xl px-3.5 py-2 text-sm transition-colors duration-150 {{ request()->routeIs('categories.*') ? 'bg-blue-50 font-semibold text-blue-700' : 'text-slate-700 hover:bg-blue-50/70 hover:text-blue-700' }}"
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
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-sm font-medium transition-all duration-200 cursor-pointer {{ $isAnalytics ? 'bg-blue-600 text-white shadow-sm shadow-blue-600/20' : 'text-slate-700 hover:bg-blue-50 hover:text-blue-700' }}"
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
                        class="absolute right-0 mt-2 w-48 rounded-2xl border border-blue-100 bg-white/95 p-1.5 shadow-lg shadow-blue-950/10 backdrop-blur-md"
                    >
                        <a
                            href="{{ route('analytics.prediction') }}"
                            class="block rounded-xl px-3.5 py-2 text-sm transition-colors duration-150 {{ request()->routeIs('analytics.prediction') ? 'bg-blue-50 font-semibold text-blue-700' : 'text-slate-700 hover:bg-blue-50/70 hover:text-blue-700' }}"
                        >
                            Prediksi
                        </a>
                        <a
                            href="{{ route('analytics.optimization') }}"
                            class="block rounded-xl px-3.5 py-2 text-sm transition-colors duration-150 {{ request()->routeIs('analytics.optimization') ? 'bg-blue-50 font-semibold text-blue-700' : 'text-slate-700 hover:bg-blue-50/70 hover:text-blue-700' }}"
                        >
                            Optimasi
                        </a>
                        <a
                            href="{{ route('analytics.adaptive') }}"
                            class="block rounded-xl px-3.5 py-2 text-sm transition-colors duration-150 {{ request()->routeIs('analytics.adaptive') ? 'bg-blue-50 font-semibold text-blue-700' : 'text-slate-700 hover:bg-blue-50/70 hover:text-blue-700' }}"
                        >
                            Adaptif
                        </a>
                        <a
                            href="{{ route('analytics.decision') }}"
                            class="block rounded-xl px-3.5 py-2 text-sm transition-colors duration-150 {{ request()->routeIs('analytics.decision') ? 'bg-blue-50 font-semibold text-blue-700' : 'text-slate-700 hover:bg-blue-50/70 hover:text-blue-700' }}"
                        >
                            Keputusan
                        </a>
                    </div>
                </div>

                {{-- Status Login / Tombol Pemilik --}}
                <div class="ml-2 pl-2 border-l border-blue-100 flex items-center gap-2">
                    @auth
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 border border-emerald-200/80">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                            Pemilik
                        </span>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button
                                type="submit"
                                class="px-3 py-1.5 rounded-xl text-xs font-semibold text-slate-600 hover:bg-rose-50 hover:text-rose-700 transition-colors cursor-pointer"
                            >
                                Keluar
                            </button>
                        </form>
                    @else
                        <a
                            href="{{ route('login') }}"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold border border-blue-200 bg-blue-50/70 text-blue-700 hover:bg-blue-100 transition-colors"
                        >
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                            </svg>
                            <span>Login</span>
                        </a>
                    @endauth
                </div>
            </div>

            {{-- Mobile Hamburger Button --}}
            <button
                type="button"
                @click="mobileOpen = !mobileOpen"
                class="md:hidden inline-flex items-center justify-center rounded-xl p-2 text-slate-700 hover:bg-blue-50 hover:text-blue-700 transition-colors cursor-pointer"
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

        {{-- Mobile Menu Drawer --}}
        <div x-cloak x-show="mobileOpen" x-transition class="md:hidden pb-4 pt-2 space-y-1.5 border-t border-blue-100/70">
            <a
                href="{{ route('home') }}"
                class="block rounded-xl px-3.5 py-2.5 text-sm font-medium {{ $isHome ? 'bg-blue-600 text-white' : 'text-slate-700 hover:bg-blue-50' }}"
            >
                Profil
            </a>

            <a
                href="{{ route('dashboard') }}"
                class="block rounded-xl px-3.5 py-2.5 text-sm font-medium {{ $isDashboard ? 'bg-blue-600 text-white' : 'text-slate-700 hover:bg-blue-50' }}"
            >
                Dashboard
            </a>

            <div x-data="{ open: {{ $isData ? 'true' : 'false' }} }" class="rounded-xl bg-blue-50/40">
                <button
                    type="button"
                    @click="open = !open"
                    class="w-full flex items-center justify-between px-3.5 py-2.5 text-sm font-medium text-slate-700 cursor-pointer"
                >
                    <span>Data</span>
                    <svg class="h-4 w-4 transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>
                <div x-show="open" x-transition class="px-2 pb-2 space-y-1">
                    <a href="{{ route('transactions.index') }}" class="block rounded-lg px-3 py-2 text-sm {{ request()->routeIs('transactions.*') ? 'bg-blue-600 text-white font-medium' : 'text-slate-600 hover:bg-blue-100/60' }}">
                        Transaksi
                    </a>
                    <a href="{{ route('categories.index') }}" class="block rounded-lg px-3 py-2 text-sm {{ request()->routeIs('categories.*') ? 'bg-blue-600 text-white font-medium' : 'text-slate-600 hover:bg-blue-100/60' }}">
                        Kategori
                    </a>
                </div>
            </div>

            <div x-data="{ open: {{ $isAnalytics ? 'true' : 'false' }} }" class="rounded-xl bg-blue-50/40">
                <button
                    type="button"
                    @click="open = !open"
                    class="w-full flex items-center justify-between px-3.5 py-2.5 text-sm font-medium text-slate-700 cursor-pointer"
                >
                    <span>Analisis</span>
                    <svg class="h-4 w-4 transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>
                <div x-show="open" x-transition class="px-2 pb-2 space-y-1">
                    <a href="{{ route('analytics.prediction') }}" class="block rounded-lg px-3 py-2 text-sm {{ request()->routeIs('analytics.prediction') ? 'bg-blue-600 text-white font-medium' : 'text-slate-600 hover:bg-blue-100/60' }}">
                        Prediksi
                    </a>
                    <a href="{{ route('analytics.optimization') }}" class="block rounded-lg px-3 py-2 text-sm {{ request()->routeIs('analytics.optimization') ? 'bg-blue-600 text-white font-medium' : 'text-slate-600 hover:bg-blue-100/60' }}">
                        Optimasi
                    </a>
                    <a href="{{ route('analytics.adaptive') }}" class="block rounded-lg px-3 py-2 text-sm {{ request()->routeIs('analytics.adaptive') ? 'bg-blue-600 text-white font-medium' : 'text-slate-600 hover:bg-blue-100/60' }}">
                        Adaptif
                    </a>
                    <a href="{{ route('analytics.decision') }}" class="block rounded-lg px-3 py-2 text-sm {{ request()->routeIs('analytics.decision') ? 'bg-blue-600 text-white font-medium' : 'text-slate-600 hover:bg-blue-100/60' }}">
                        Keputusan
                    </a>
                </div>
            </div>

            <div class="pt-2 border-t border-blue-100/70">
                @auth
                    <div class="flex items-center justify-between px-3.5 py-2">
                        <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700">
                            <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                            Mode Pemilik ({{ auth()->user()->name }})
                        </span>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="rounded-lg bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 cursor-pointer">
                                Keluar
                            </button>
                        </form>
                    </div>
                @else
                    <a
                        href="{{ route('login') }}"
                        class="block rounded-xl px-3.5 py-2.5 text-center text-sm font-semibold border border-blue-200 bg-blue-50/80 text-blue-700"
                    >
                        Login Pemilik
                    </a>
                @endauth
            </div>
        </div>
    </nav>
</header>
