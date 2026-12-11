@extends('layouts.app')

@section('title', 'Profil — Ibnu Said')

@section('content')
<div class="space-y-8">
    {{-- Hero Profil Ibnu Said --}}
    <section class="glass-card p-6 sm:p-10 relative overflow-hidden">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
            {{-- Informasi Profil & Proyek --}}
            <div class="lg:col-span-7 space-y-5">
                <div class="inline-flex items-center gap-2 rounded-full border border-blue-200 bg-blue-50/80 px-3.5 py-1 text-xs font-semibold text-blue-700 dark:border-blue-800 dark:bg-blue-950/60 dark:text-blue-300">
                    <span class="h-2 w-2 rounded-full bg-blue-600 dark:bg-blue-400"></span>
                    <span>Profil Mahasiswa &amp; Pengembang Aplikasi</span>
                </div>

                <div>
                    <h1 class="text-3xl sm:text-4xl font-bold tracking-tight text-slate-900 dark:text-white">
                        Ibnu Said
                    </h1>
                    <p class="mt-2 text-base sm:text-lg font-semibold text-blue-700 dark:text-blue-400">
                        Mahasiswa Sistem Informasi &bull; Universitas Pamulang
                    </p>
                </div>

                <p class="text-sm sm:text-base leading-relaxed text-slate-600 dark:text-slate-300 max-w-2xl">
                    Selamat datang di aplikasi <span class="font-semibold text-slate-800 dark:text-white">Dashboard Rekap Keuangan Bulanan</span>
                    berbasis <span class="font-semibold text-blue-700 dark:text-blue-400">Business Intelligence Adaptif</span>.
                    Sistem ini menggabungkan 3 komponen utama &mdash; <span class="font-semibold text-slate-800 dark:text-white">Prediksi, Optimasi, dan Adaptability</span>
                    &mdash; beserta dukungan keputusan finansial (<em>Financial Decision Support</em>) untuk mengelola keuangan periode Juli–Desember 2026.
                </p>

                {{-- Statistik Singkat dari Database --}}
                <div class="grid grid-cols-3 gap-3 pt-1 max-w-lg">
                    <div class="rounded-xl border border-blue-100 bg-blue-50/50 p-3 dark:border-slate-700/80 dark:bg-slate-800/70">
                        <span class="block text-[11px] font-medium text-slate-500 dark:text-slate-400">Total Transaksi</span>
                        <span class="mt-0.5 block text-lg font-bold text-slate-900 dark:text-white">{{ $totalTransactions }}</span>
                    </div>
                    <div class="rounded-xl border border-blue-100 bg-blue-50/50 p-3 dark:border-slate-700/80 dark:bg-slate-800/70">
                        <span class="block text-[11px] font-medium text-slate-500 dark:text-slate-400">Kategori</span>
                        <span class="mt-0.5 block text-lg font-bold text-slate-900 dark:text-white">{{ $totalCategories }}</span>
                    </div>
                    <div class="rounded-xl border border-blue-100 bg-blue-50/50 p-3 dark:border-slate-700/80 dark:bg-slate-800/70">
                        <span class="block text-[11px] font-medium text-slate-500 dark:text-slate-400">Saldo Saat Ini</span>
                        <span class="mt-0.5 block text-sm sm:text-base font-bold text-blue-700 dark:text-blue-400 truncate">{{ $balanceFormatted }}</span>
                    </div>
                </div>

                {{-- Tombol Aksi Utama --}}
                <div class="flex flex-wrap items-center gap-3 pt-2">
                    <a href="{{ route('dashboard') }}" class="btn-primary px-5 py-3">
                        <span>Buka Dashboard Keuangan</span>
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                        </svg>
                    </a>
                    <a href="{{ route('transactions.index') }}" class="btn-secondary px-5 py-3">
                        Lihat Data Transaksi
                    </a>
                </div>
            </div>

            {{-- Foto Profil --}}
            <div class="lg:col-span-5 flex justify-center lg:justify-end">
                <div class="w-full max-w-xs sm:max-w-sm rounded-3xl border border-blue-100 bg-gradient-to-b from-blue-50/90 via-white to-blue-50/60 p-4 shadow-md shadow-blue-950/5 dark:border-slate-700 dark:from-slate-800/90 dark:via-slate-900 dark:to-slate-800/70">
                    <div class="overflow-hidden rounded-2xl bg-white border border-blue-100/70 dark:bg-slate-800 dark:border-slate-700">
                        <img
                            src="{{ asset('images/nuu.jpeg') }}"
                            alt="Foto Profil Ibnu Said"
                            class="w-full aspect-[4/5] object-cover object-top"
                        >
                    </div>
                    <div class="mt-3 text-center">
                        <p class="text-sm font-bold text-slate-900 dark:text-white">Ibnu Said</p>
                        <p class="text-xs font-medium text-blue-700 dark:text-blue-400">Sistem Informasi &mdash; Universitas Pamulang</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Pintasan Fitur Utama --}}
    <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <a href="{{ route('dashboard') }}" class="glass-card card-hover p-6 block group">
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 text-blue-600 mb-4 group-hover:bg-blue-600 group-hover:text-white transition-colors dark:bg-blue-950/70 dark:text-blue-400">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 3v18h18M9 17V9m4 8V5m4 12v-4" />
                </svg>
            </div>
            <h2 class="text-base font-bold text-slate-900 dark:text-white">1. Dashboard &amp; Rekap</h2>
            <p class="mt-1.5 text-sm text-slate-600 dark:text-slate-400">
                Pantau total pemasukan, pengeluaran, sisa saldo, grafik bulanan, metode pembayaran, dan filter per bulan.
            </p>
        </a>

        <a href="{{ route('analytics.prediction') }}" class="glass-card card-hover p-6 block group">
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-sky-50 text-sky-600 mb-4 group-hover:bg-blue-600 group-hover:text-white transition-colors dark:bg-sky-950/70 dark:text-sky-400">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z" />
                </svg>
            </div>
            <h2 class="text-base font-bold text-slate-900 dark:text-white">2. Prediksi Pengeluaran</h2>
            <p class="mt-1.5 text-sm text-slate-600 dark:text-slate-400">
                Bandingkan akurasi Regresi Linear dan Moving Average 3 Bulan menggunakan metrik MAE dan MAPE.
            </p>
        </a>

        <a href="{{ route('analytics.optimization') }}" class="glass-card card-hover p-6 block group">
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 mb-4 group-hover:bg-blue-600 group-hover:text-white transition-colors dark:bg-indigo-950/70 dark:text-indigo-400">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1" />
                </svg>
            </div>
            <h2 class="text-base font-bold text-slate-900 dark:text-white">3. Optimasi &amp; Adaptability</h2>
            <p class="mt-1.5 text-sm text-slate-600 dark:text-slate-400">
                Kunci biaya tetap, optimalkan target tabungan, dan lakukan re-budgeting otomatis saat ada pengeluaran tak terduga.
            </p>
        </a>

        <a href="{{ route('analytics.decision') }}" class="glass-card card-hover p-6 block group">
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 mb-4 group-hover:bg-blue-600 group-hover:text-white transition-colors dark:bg-emerald-950/70 dark:text-emerald-400">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <h2 class="text-base font-bold text-slate-900 dark:text-white">4. Decision Support</h2>
            <p class="mt-1.5 text-sm text-slate-600 dark:text-slate-400">
                Rekomendasi keputusan prioritas, skor kesehatan kas, dan simulasi beli sekarang atau tunda.
            </p>
        </a>
    </section>
</div>
@endsection
