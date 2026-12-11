@extends('layouts.app')

@section('title', 'Keputusan Keuangan')

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Financial Decision Support</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                Rekomendasi dan keputusan pengelolaan keuangan pribadi berdasarkan sintesis Dashboard BI dan Business Intelligence Adaptif (Prediksi, Optimasi, dan Adaptability).
            </p>
        </div>
        <span class="inline-flex items-center rounded-full border px-3.5 py-1.5 text-xs font-semibold {{ $score['status']['badge_class'] }}">
            Status: {{ $score['status']['label'] }} ({{ $score['total'] }}/100)
        </span>
    </div>

    {{-- Alur Arsitektur Personal Financial Intelligence (Sesuai Kerangka Proyek) --}}
    <div class="glass-card p-5">
        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-3">
            Alur Arsitektur Personal Financial Intelligence
        </p>
        <div class="grid grid-cols-1 sm:grid-cols-5 gap-2.5 text-xs">
            <div class="rounded-xl border border-slate-200/80 dark:border-slate-700 bg-white/80 dark:bg-slate-800/70 p-3">
                <span class="font-bold text-slate-800 dark:text-slate-200 block">1. Financial Dataset</span>
                <span class="text-slate-500 dark:text-slate-400">Pemasukan, pengeluaran, tabungan, anggaran</span>
            </div>
            <div class="rounded-xl border border-slate-200/80 dark:border-slate-700 bg-white/80 dark:bg-slate-800/70 p-3">
                <span class="font-bold text-slate-800 dark:text-slate-200 block">2. Data Preparation</span>
                <span class="text-slate-500 dark:text-slate-400">Cleaning CSV, validasi, kategorisasi</span>
            </div>
            <a href="{{ route('dashboard') }}" class="rounded-xl border border-blue-100 dark:border-blue-900/70 bg-blue-50/40 dark:bg-blue-950/40 p-3 hover:bg-blue-50 dark:hover:bg-blue-950/70 transition-colors">
                <span class="font-bold text-blue-800 dark:text-blue-300 block">3. Traditional BI</span>
                <span class="text-slate-600 dark:text-slate-300">Dashboard, KPI, laporan historis</span>
            </a>
            <a href="{{ route('analytics.prediction') }}" class="rounded-xl border border-blue-100 dark:border-blue-900/70 bg-blue-50/40 dark:bg-blue-950/40 p-3 hover:bg-blue-50 dark:hover:bg-blue-950/70 transition-colors">
                <span class="font-bold text-blue-800 dark:text-blue-300 block">4. BI Adaptif</span>
                <span class="text-slate-600 dark:text-slate-300">Prediksi, Optimasi, Adaptability</span>
            </a>
            <div class="rounded-xl border border-blue-600 bg-blue-600 text-white p-3 shadow-xs">
                <span class="font-bold block">5. Decision Support</span>
                <span class="text-blue-100">Rekomendasi &amp; keputusan aksi</span>
            </div>
        </div>
    </div>

    {{-- 4 KPI Keputusan Praktis Bulan Depan --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="glass-card card-hover p-5">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Batas Aman Belanja {{ $nextMonth['short_label'] }}</span>
            <p class="mt-2 text-xl font-bold text-slate-900 dark:text-white">{{ \App\Support\Format::rupiah($kpis['safe_spending_cap']) }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Setelah kunci tabungan {{ \App\Support\Format::rupiah($kpis['next_savings_target']) }}</p>
        </div>

        <div class="glass-card card-hover p-5">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Plafon Harian Aman</span>
            <p class="mt-2 text-xl font-bold text-blue-700 dark:text-blue-400">{{ \App\Support\Format::rupiah($kpis['daily_safe_limit']) }} <span class="text-xs font-medium text-slate-500 dark:text-slate-400">/ hari</span></p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Patokan maksimal belanja harian</p>
        </div>

        <div class="glass-card card-hover p-5">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Ketahanan Dana Darurat</span>
            <p class="mt-2 text-xl font-bold text-emerald-700 dark:text-emerald-400">{{ number_format($kpis['runway_months'], 1, ',', '.') }} Bulan</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Saldo kas {{ \App\Support\Format::rupiah($kpis['current_balance']) }}</p>
        </div>

        <div class="glass-card card-hover p-5 bg-gradient-to-br from-blue-600 to-blue-700 text-white border-blue-200 dark:border-blue-500/40">
            <span class="text-xs font-semibold uppercase tracking-wider text-blue-100">Skor Kesehatan Finansial</span>
            <p class="mt-2 text-2xl font-bold text-white">{{ $score['total'] }} <span class="text-sm font-normal text-blue-100">/ 100</span></p>
            <p class="mt-1 text-xs text-blue-100">{{ $score['status']['label'] }}</p>
        </div>
    </div>

    {{-- Skor 4 Pilar + Grafik Indeks Keputusan --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div class="glass-card card-hover p-6 lg:col-span-7 space-y-4">
            <div>
                <h2 class="text-base font-semibold text-slate-900 dark:text-white">Evaluasi 4 Pilar Kesehatan Keuangan</h2>
                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ $score['status']['summary'] }}</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @foreach ($score['pillars'] as $pillar)
                    <div class="rounded-xl border border-blue-100/80 dark:border-slate-700/80 bg-blue-50/30 dark:bg-slate-800/60 p-3.5">
                        <div class="flex items-center justify-between text-xs font-semibold">
                            <span class="text-slate-800 dark:text-slate-200">{{ $pillar['label'] }}</span>
                            <span class="text-blue-700 dark:text-blue-400">{{ $pillar['score'] }}/{{ $pillar['max'] }}</span>
                        </div>
                        <div class="mt-2 h-2 w-full rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                            <div
                                class="h-full rounded-full bg-blue-600"
                                style="width: {{ ($pillar['score'] / $pillar['max']) * 100 }}%"
                            ></div>
                        </div>
                        <p class="mt-2 text-xs font-medium text-slate-700 dark:text-slate-300">{{ $pillar['metric'] }}</p>
                        <p class="text-[11px] text-slate-400 dark:text-slate-500">{{ $pillar['target'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="glass-card card-hover p-6 lg:col-span-5 flex flex-col">
            <div class="mb-3">
                <h2 class="text-base font-semibold text-slate-900 dark:text-white">Profil Skor per Pilar</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Skala maksimal 25 poin tiap indikator</p>
            </div>
            <div class="relative flex-1 min-h-[210px]">
                <canvas id="decisionPillarChart"></canvas>
            </div>
        </div>
    </div>

    {{-- Rekomendasi & Keputusan Pengelolaan Keuangan Pribadi --}}
    <div class="glass-card p-6 space-y-4">
        <div>
            <h2 class="text-base font-semibold text-slate-900 dark:text-white">Rekomendasi &amp; Keputusan Prioritas ({{ $nextMonth['label'] }})</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Keputusan konkrit yang dihasilkan otomatis dari gabungan analisis historis, Prediksi, Optimasi, dan Adaptability.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach ($decisions as $dec)
                <div class="rounded-2xl border border-blue-100 dark:border-slate-700/80 bg-white/90 dark:bg-slate-800/70 p-5 shadow-xs flex flex-col justify-between gap-3">
                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-semibold text-blue-700 dark:text-blue-400">{{ $dec['category'] }}</span>
                            <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $dec['priority_class'] }}">
                                {{ $dec['priority'] }}
                            </span>
                        </div>
                        <h3 class="text-sm sm:text-base font-bold text-slate-900 dark:text-white">{{ $dec['title'] }}</h3>
                        <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed">{{ $dec['detail'] }}</p>
                    </div>
                    <div class="pt-2 border-t border-slate-100 dark:border-slate-700/70 text-[11px] text-slate-400 dark:text-slate-500">
                        Sumber: {{ $dec['source'] }}
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Simulator Keputusan Pembelian ("Beli Sekarang atau Tunda?") --}}
    <div class="glass-card p-6 space-y-5">
        <div>
            <h2 class="text-base font-semibold text-slate-900 dark:text-white">Simulator Keputusan Pembelian (Beli Sekarang atau Tunda?)</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Uji rencana pengeluaran baru terhadap sisa ruang anggaran bulan depan dan batas aman dana darurat 3 bulan.
            </p>
        </div>

        <form method="GET" action="{{ route('analytics.decision') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
            <div>
                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Rencana Pembelian</label>
                <input
                    type="text"
                    name="item_name"
                    value="{{ $purchaseSimulation['item_name'] }}"
                    placeholder="Contoh: Headset Kuliah"
                    class="input-field"
                >
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Estimasi Harga (Rp)</label>
                <input
                    type="number"
                    name="item_cost"
                    min="0"
                    step="25000"
                    value="{{ $purchaseSimulation['item_cost'] }}"
                    required
                    class="input-field"
                >
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Sifat Pengeluaran</label>
                <select name="item_priority" class="input-field">
                    <option value="wants" @selected($purchaseSimulation['priority'] === 'wants')>Keinginan / Hiburan</option>
                    <option value="needs" @selected($purchaseSimulation['priority'] === 'needs')>Kebutuhan Penting / Kuliah</option>
                </select>
            </div>

            <button type="submit" class="btn-primary">Analisis Keputusan</button>
        </form>

        <div class="rounded-2xl border p-5 {{ $purchaseSimulation['badge_class'] }}">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="text-xs font-bold uppercase tracking-wider">Keputusan Sistem: {{ $purchaseSimulation['badge'] }}</span>
                <span class="text-xs font-semibold">
                    {{ $purchaseSimulation['item_name'] }} &bull; {{ \App\Support\Format::rupiah($purchaseSimulation['item_cost']) }}
                </span>
            </div>
            <p class="mt-2 text-sm font-bold">{{ $purchaseSimulation['verdict'] }}</p>
            <p class="mt-1 text-xs opacity-90">{{ $purchaseSimulation['reason'] }}</p>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const pillars = @js($score['pillars']);
    const canvas = document.getElementById('decisionPillarChart');
    if (!canvas || !window.Chart) return;

    new window.Chart(canvas.getContext('2d'), {
        type: 'bar',
        data: {
            labels: pillars.map(p => p.label),
            datasets: [{
                label: 'Skor',
                data: pillars.map(p => p.score),
                backgroundColor: ['#2563eb', '#0ea5e9', '#38bdf8', '#10b981'],
                borderRadius: 8,
                maxBarThickness: 26,
            }],
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            animation: { duration: 250 },
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: (ctx) => `Skor: ${ctx.raw} / 25 poin`,
                    },
                },
            },
            scales: {
                x: {
                    min: 0,
                    max: 25,
                    grid: { color: 'rgba(148, 163, 184, 0.15)' },
                },
                y: {
                    grid: { display: false },
                },
            },
        },
    });
    if (window.syncChartDefaults) window.syncChartDefaults();
});
</script>
@endpush
