@extends('layouts.app')

@section('title', 'Dashboard')

@php
    $dashboardPayload = [
        'selectedMonth' => $selectedMonth,
        'selectedMonthLabel' => $selectedMonthLabel,
        'summary' => $summary,
        'savingsProgress' => $savingsProgress,
        'monthlySeries' => $monthlySeries,
        'expenseByCategory' => $expenseByCategory,
        'paymentSummaries' => $paymentSummaries,
        'latestTransactions' => $latestTransactions,
    ];
@endphp

@section('content')
<div x-data="dashboardPage(@js($dashboardPayload))" @theme-changed.window="updateCharts()" class="space-y-6">
    {{-- Header + Filter Bulan --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Dashboard Keuangan</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                Periode aktif: <span class="font-semibold text-blue-700 dark:text-blue-400" x-text="state.selectedMonthLabel"></span>
            </p>
        </div>

        <div class="flex items-center gap-3">
            <label for="month-filter" class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                Filter Bulan
            </label>
            <select
                id="month-filter"
                x-model="state.selectedMonth"
                @change="fetchMonthData()"
                class="input-field w-56 cursor-pointer"
            >
                <option value="all">Semua Bulan (Jul – Des 2026)</option>
                @foreach ($availableMonths as $m)
                    <option value="{{ $m['value'] }}">{{ $m['label'] }}</option>
                @endforeach
            </select>
        </div>
    </div>

    {{-- 3 Kartu Ringkasan --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <div class="glass-card card-hover p-6">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total Pemasukan</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-950/60 dark:text-emerald-400">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 19V5m0 0l-5 5m5-5l5 5" />
                    </svg>
                </span>
            </div>
            <p class="mt-3 text-2xl sm:text-3xl font-bold tracking-tight text-slate-900 dark:text-white" x-text="state.summary.income_formatted"></p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Akumulasi dana masuk</p>
        </div>

        <div class="glass-card card-hover p-6">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total Pengeluaran</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-rose-50 text-rose-600 dark:bg-rose-950/60 dark:text-rose-400">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m0 0l5-5m-5 5l-5-5" />
                    </svg>
                </span>
            </div>
            <p class="mt-3 text-2xl sm:text-3xl font-bold tracking-tight text-slate-900 dark:text-white" x-text="state.summary.expense_formatted"></p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Total belanja &amp; tagihan</p>
        </div>

        <div class="glass-card card-hover p-6 border-blue-200/90 dark:border-blue-500/40 bg-gradient-to-br from-blue-600 to-blue-700 text-white">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-blue-100">Sisa Saldo</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-white/15 text-white">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                </span>
            </div>
            <p class="mt-3 text-2xl sm:text-3xl font-bold tracking-tight text-white" x-text="state.summary.balance_formatted"></p>
            <p class="mt-1 text-xs text-blue-100">Selisih pemasukan dikurangi pengeluaran</p>
        </div>
    </div>

    {{-- Kartu Target Tabungan Bulanan --}}
    <div class="glass-card card-hover p-5 sm:p-6">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="space-y-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-base font-semibold text-slate-900 dark:text-white">Target Tabungan</h2>
                    <span class="text-xs text-slate-500 dark:text-slate-400" x-text="'(' + state.selectedMonthLabel + ')'"></span>
                    <template x-if="state.savingsProgress.has_target">
                        <span
                            class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold border"
                            :class="state.savingsProgress.achieved ? 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800/70' : 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-800/70'"
                            x-text="state.savingsProgress.achieved ? 'Target Tercapai' : 'Belum Tercapai'"
                        ></span>
                    </template>
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400" x-show="state.savingsProgress.has_target">
                    Realisasi tabungan: <span class="font-semibold text-slate-800 dark:text-slate-200" x-text="state.savingsProgress.actual_formatted"></span>
                    dari target <span class="font-semibold text-blue-700 dark:text-blue-400" x-text="state.savingsProgress.target_formatted"></span>
                    (selisih <span class="font-semibold" :class="state.savingsProgress.gap >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'" x-text="state.savingsProgress.gap_formatted"></span>)
                </p>
                <p class="text-xs text-slate-400 dark:text-slate-500" x-show="!state.savingsProgress.has_target">
                    Belum ada target tabungan untuk bulan ini.
                </p>
            </div>

            <div class="flex items-center gap-4 md:w-80">
                <div class="flex-1" x-show="state.savingsProgress.has_target">
                    <div class="flex items-center justify-between text-xs mb-1">
                        <span class="text-slate-500 dark:text-slate-400">Capaian</span>
                        <span class="font-bold text-slate-800 dark:text-slate-200" x-text="state.savingsProgress.percent + '%'"></span>
                    </div>
                    <div class="h-2.5 w-full rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                        <div
                            class="h-full rounded-full transition-all duration-300"
                            :class="state.savingsProgress.achieved ? 'bg-emerald-500' : 'bg-blue-600'"
                            :style="`width: ${Math.min(100, Math.max(0, state.savingsProgress.percent))}%`"
                        ></div>
                    </div>
                </div>
                <a href="{{ route('analytics.optimization') }}" class="btn-secondary py-2 px-3 text-xs shrink-0">
                    Atur Target &rarr;
                </a>
            </div>
        </div>
    </div>

    {{-- Bagian Grafik (Maksimal 2 Grafik per Bagian Layar) --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        {{-- Grafik Batang Pemasukan vs Pengeluaran per Bulan --}}
        <div class="glass-card card-hover p-6 lg:col-span-2">
            <div class="flex items-center justify-between gap-2 mb-4">
                <div>
                    <h2 class="text-base font-semibold text-slate-900 dark:text-white">Pemasukan vs Pengeluaran per Bulan</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Perbandingan arus kas bulanan (Juli – Desember 2026)</p>
                </div>
            </div>
            <div class="relative h-72">
                <canvas x-ref="monthlyCanvas"></canvas>
            </div>
        </div>

        {{-- Grafik Donat Pengeluaran per Kategori --}}
        <div class="glass-card card-hover p-6 flex flex-col">
            <div class="mb-4">
                <h2 class="text-base font-semibold text-slate-900 dark:text-white">Pengeluaran per Kategori</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400" x-text="state.selectedMonthLabel"></p>
            </div>
            <div class="relative h-52 flex items-center justify-center" x-show="state.expenseByCategory.length > 0">
                <canvas x-ref="categoryCanvas"></canvas>
            </div>
            <div x-show="state.expenseByCategory.length === 0" class="flex-1 flex items-center justify-center text-sm text-slate-400 dark:text-slate-500 py-10">
                Belum ada pengeluaran pada bulan ini.
            </div>
            <ul class="mt-4 space-y-2 text-xs" x-show="state.expenseByCategory.length > 0">
                <template x-for="(item, idx) in state.expenseByCategory" :key="item.name">
                    <li class="flex items-center justify-between gap-2">
                        <span class="flex items-center gap-2 text-slate-700 dark:text-slate-300 truncate">
                            <span class="h-2.5 w-2.5 rounded-full shrink-0" :style="`background-color: ${palette[idx % palette.length]}`"></span>
                            <span class="truncate" x-text="item.name"></span>
                        </span>
                        <span class="font-semibold text-slate-900 dark:text-white shrink-0" x-text="item.formatted"></span>
                    </li>
                </template>
            </ul>
        </div>
    </div>

    {{-- Ringkasan Metode Pembayaran & 5 Transaksi Terakhir --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        {{-- Ringkasan per Metode Pembayaran --}}
        <div class="glass-card card-hover p-6">
            <h2 class="text-base font-semibold text-slate-900 dark:text-white">Ringkasan Metode Pembayaran</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 mb-4" x-text="state.selectedMonthLabel"></p>

            <div class="space-y-3">
                <template x-for="method in state.paymentSummaries" :key="method.name">
                    <div class="rounded-xl border border-blue-100 dark:border-slate-700/80 bg-blue-50/40 dark:bg-slate-800/60 p-3.5 transition-colors duration-200 hover:bg-blue-50/80 dark:hover:bg-slate-800">
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-semibold text-slate-800 dark:text-slate-200" x-text="method.name"></span>
                            <span class="text-xs font-semibold text-blue-700 dark:text-blue-400" x-text="method.net_formatted"></span>
                        </div>
                        <div class="mt-2 grid grid-cols-2 gap-2 text-xs">
                            <div>
                                <span class="text-slate-500 dark:text-slate-400 block">Pemasukan</span>
                                <span class="font-medium text-emerald-700 dark:text-emerald-400" x-text="method.income_formatted"></span>
                            </div>
                            <div class="text-right">
                                <span class="text-slate-500 dark:text-slate-400 block">Pengeluaran</span>
                                <span class="font-medium text-rose-700 dark:text-rose-400" x-text="method.expense_formatted"></span>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        {{-- 5 Transaksi Terakhir --}}
        <div class="glass-card card-hover p-6 lg:col-span-2">
            <div class="flex items-center justify-between gap-2 mb-4">
                <div>
                    <h2 class="text-base font-semibold text-slate-900 dark:text-white">5 Transaksi Terakhir</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400" x-text="state.selectedMonthLabel"></p>
                </div>
                <a href="{{ route('transactions.index') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700 dark:text-blue-400 dark:hover:text-blue-300">
                    Lihat semua &rarr;
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-blue-100 dark:border-slate-800 text-xs uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            <th class="pb-3 font-semibold">Tanggal</th>
                            <th class="pb-3 font-semibold">Kategori</th>
                            <th class="pb-3 font-semibold">Metode</th>
                            <th class="pb-3 font-semibold">Keterangan</th>
                            <th class="pb-3 font-semibold text-right">Nominal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <template x-if="state.latestTransactions.length === 0">
                            <tr>
                                <td colspan="5" class="py-8 text-center text-sm text-slate-400 dark:text-slate-500">
                                    Tidak ada transaksi pada periode ini.
                                </td>
                            </tr>
                        </template>
                        <template x-for="trx in state.latestTransactions" :key="trx.id">
                            <tr class="hover:bg-blue-50/40 dark:hover:bg-slate-800/60 transition-colors">
                                <td class="py-3 pr-3 whitespace-nowrap text-xs text-slate-600 dark:text-slate-400" x-text="trx.date_formatted"></td>
                                <td class="py-3 pr-3 whitespace-nowrap">
                                    <span class="inline-flex items-center rounded-lg bg-slate-100 dark:bg-slate-800 px-2 py-0.5 text-xs font-medium text-slate-700 dark:text-slate-200" x-text="trx.category"></span>
                                </td>
                                <td class="py-3 pr-3 whitespace-nowrap text-xs text-slate-600 dark:text-slate-400" x-text="trx.payment_method"></td>
                                <td class="py-3 pr-3 text-xs text-slate-700 dark:text-slate-300 max-w-[180px] truncate" x-text="trx.description"></td>
                                <td class="py-3 whitespace-nowrap text-right text-xs font-semibold"
                                    :class="trx.type === 'income' ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'"
                                    x-text="(trx.type === 'income' ? '+' : '-') + ' ' + trx.amount_formatted">
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('dashboardPage', (initialState) => ({
        state: initialState,
        palette: ['#2563eb', '#0ea5e9', '#38bdf8', '#6366f1', '#14b8a6', '#f59e0b'],
        monthlyChart: null,
        categoryChart: null,

        init() {
            this.$nextTick(() => {
                this.renderMonthlyChart();
                this.renderCategoryChart();
                if (window.syncChartDefaults) window.syncChartDefaults();
            });
        },

        async fetchMonthData() {
            const url = `{{ route('dashboard.data') }}?month=${encodeURIComponent(this.state.selectedMonth)}`;
            const response = await fetch(url, { headers: { 'Accept': 'application/json' } });
            if (!response.ok) return;

            const data = await response.json();
            this.state.selectedMonth = data.selectedMonth;
            this.state.selectedMonthLabel = data.selectedMonthLabel;
            this.state.summary = data.summary;
            this.state.savingsProgress = data.savingsProgress;
            this.state.monthlySeries = data.monthlySeries;
            this.state.expenseByCategory = data.expenseByCategory;
            this.state.paymentSummaries = data.paymentSummaries;
            this.state.latestTransactions = data.latestTransactions;

            const nextUrl = this.state.selectedMonth === 'all'
                ? '{{ route('dashboard') }}'
                : `{{ route('dashboard') }}?month=${encodeURIComponent(this.state.selectedMonth)}`;
            window.history.replaceState({}, '', nextUrl);

            this.updateCharts();
        },

        formatRupiah(value) {
            return 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(value));
        },

        renderMonthlyChart() {
            const ctx = this.$refs.monthlyCanvas.getContext('2d');
            const labels = this.state.monthlySeries.map(item => item.label);
            const incomes = this.state.monthlySeries.map(item => item.income);
            const expenses = this.state.monthlySeries.map(item => item.expense);

            this.monthlyChart = new window.Chart(ctx, {
                type: 'bar',
                data: {
                    labels,
                    datasets: [
                        {
                            label: 'Pemasukan',
                            data: incomes,
                            backgroundColor: this.barColors('#2563eb', '#93c5fd', '#1e3a8a'),
                            borderRadius: 8,
                            maxBarThickness: 28,
                        },
                        {
                            label: 'Pengeluaran',
                            data: expenses,
                            backgroundColor: this.barColors('#0ea5e9', '#bae6fd', '#0c4a6e'),
                            borderRadius: 8,
                            maxBarThickness: 28,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: { duration: 250 },
                    plugins: {
                        legend: { position: 'top', align: 'end' },
                        tooltip: {
                            callbacks: {
                                label: (ctx) => `${ctx.dataset.label}: ${this.formatRupiah(ctx.raw)}`,
                            },
                        },
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: { color: 'rgba(148, 163, 184, 0.15)' },
                            ticks: {
                                callback: (val) => 'Rp ' + new Intl.NumberFormat('id-ID').format(val),
                            },
                        },
                        x: {
                            grid: { display: false },
                        },
                    },
                },
            });
        },

        barColors(activeColor, mutedLight, mutedDark) {
            const isDark = document.documentElement.classList.contains('dark');
            const muted = isDark ? mutedDark : mutedLight;
            return this.state.monthlySeries.map(item =>
                this.state.selectedMonth === 'all' || this.state.selectedMonth === item.month
                    ? activeColor
                    : muted
            );
        },

        renderCategoryChart() {
            if (!this.$refs.categoryCanvas) return;
            const ctx = this.$refs.categoryCanvas.getContext('2d');
            const labels = this.state.expenseByCategory.map(item => item.name);
            const values = this.state.expenseByCategory.map(item => item.total);

            this.categoryChart = new window.Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels,
                    datasets: [{
                        data: values,
                        backgroundColor: labels.map((_, idx) => this.palette[idx % this.palette.length]),
                        borderWidth: 2,
                        borderColor: document.documentElement.classList.contains('dark') ? '#0f172a' : '#ffffff',
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '65%',
                    animation: { duration: 250 },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: (ctx) => `${ctx.label}: ${this.formatRupiah(ctx.raw)}`,
                            },
                        },
                    },
                },
            });
        },

        updateCharts() {
            if (this.monthlyChart) {
                this.monthlyChart.data.datasets[0].backgroundColor = this.barColors('#2563eb', '#93c5fd', '#1e3a8a');
                this.monthlyChart.data.datasets[1].backgroundColor = this.barColors('#0ea5e9', '#bae6fd', '#0c4a6e');
                this.monthlyChart.update();
            }

            if (this.categoryChart) {
                const labels = this.state.expenseByCategory.map(item => item.name);
                const values = this.state.expenseByCategory.map(item => item.total);
                this.categoryChart.data.labels = labels;
                this.categoryChart.data.datasets[0].data = values;
                this.categoryChart.data.datasets[0].backgroundColor = labels.map((_, idx) => this.palette[idx % this.palette.length]);
                this.categoryChart.data.datasets[0].borderColor = document.documentElement.classList.contains('dark') ? '#0f172a' : '#ffffff';
                this.categoryChart.update();
            }
        },
    }));
});
</script>
@endpush
