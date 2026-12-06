@extends('layouts.app')

@section('title', 'Anggaran Adaptif')

@section('content')
<div class="space-y-6">
    {{-- Header + Pilih Bulan Evaluasi --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Sistem Anggaran Adaptif</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                Evaluasi error prediksi otomatis diperbarui saat ada data baru, dan batas anggaran menyesuaikan realisasi bulan sebelumnya.
            </p>
        </div>

        @if (count($availableMonths) > 0)
            <form method="GET" action="{{ route('analytics.adaptive') }}" class="flex items-center gap-2">
                <label for="adaptive-month" class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Bulan Pantauan</label>
                <select
                    id="adaptive-month"
                    name="month"
                    onchange="this.form.submit()"
                    class="input-field w-52 cursor-pointer"
                >
                    @foreach ($availableMonths as $m)
                        <option value="{{ $m['value'] }}" @selected($selectedMonth === $m['value'])>{{ $m['label'] }}</option>
                    @endforeach
                </select>
            </form>
        @endif
    </div>

    {{-- Bagian 1: Pembaruan Metode Prediksi Otomatis --}}
    <div class="glass-card card-hover p-6">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center rounded-full bg-blue-600 px-3 py-0.5 text-xs font-semibold text-white">
                        Otomatis Terpilih
                    </span>
                    <span class="text-xs text-slate-500 dark:text-slate-400">
                        Dihitung ulang dari {{ $totalTransactions }} transaksi (terakhir: {{ $latestDateFormatted }})
                    </span>
                </div>
                <h2 class="mt-2 text-lg font-bold text-slate-900 dark:text-white">
                    Metode Terbaik Saat Ini: {{ $prediction['metrics']['best_method_label'] }}
                </h2>
                <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                    Setiap ada transaksi baru pada menu Transaksi, MAE dan MAPE kedua metode dihitung ulang otomatis untuk memilih metode dengan error terkecil.
                </p>
            </div>

            <div class="grid grid-cols-2 gap-3 shrink-0">
                <div class="rounded-xl border border-blue-100 dark:border-blue-900/70 bg-blue-50/60 dark:bg-blue-950/40 px-4 py-3">
                    <span class="block text-[11px] font-semibold uppercase text-slate-500 dark:text-slate-400">Moving Average 3 Bln</span>
                    <span class="block mt-0.5 text-sm font-bold text-slate-900 dark:text-white">
                        MAPE {{ number_format($prediction['metrics']['moving_average']['mape'], 2, ',', '.') }}%
                    </span>
                    <span class="block text-xs text-slate-500 dark:text-slate-400">
                        MAE {{ \App\Support\Format::rupiah($prediction['metrics']['moving_average']['mae']) }}
                    </span>
                </div>
                <div class="rounded-xl border border-slate-200/80 dark:border-slate-700 bg-white/80 dark:bg-slate-800/70 px-4 py-3">
                    <span class="block text-[11px] font-semibold uppercase text-slate-500 dark:text-slate-400">Regresi Linear</span>
                    <span class="block mt-0.5 text-sm font-bold text-slate-900 dark:text-white">
                        MAPE {{ number_format($prediction['metrics']['linear']['mape'], 2, ',', '.') }}%
                    </span>
                    <span class="block text-xs text-slate-500 dark:text-slate-400">
                        MAE {{ \App\Support\Format::rupiah($prediction['metrics']['linear']['mae']) }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    {{-- Ringkasan Status Kategori --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="glass-card p-5 flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">Aman (&lt; 80%)</span>
                <p class="mt-1 text-2xl font-bold text-slate-900 dark:text-white">{{ $summaryCounts['aman'] }} Kategori</p>
            </div>
            <span class="h-3 w-3 rounded-full bg-emerald-500"></span>
        </div>

        <div class="glass-card p-5 flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold uppercase tracking-wider text-amber-700 dark:text-amber-400">Waspada (80–100%)</span>
                <p class="mt-1 text-2xl font-bold text-slate-900 dark:text-white">{{ $summaryCounts['waspada'] }} Kategori</p>
            </div>
            <span class="h-3 w-3 rounded-full bg-amber-500"></span>
        </div>

        <div class="glass-card p-5 flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold uppercase tracking-wider text-rose-700 dark:text-rose-400">Melebihi (&gt; 100%)</span>
                <p class="mt-1 text-2xl font-bold text-slate-900 dark:text-white">{{ $summaryCounts['melebihi'] }} Kategori</p>
            </div>
            <span class="h-3 w-3 rounded-full bg-rose-500"></span>
        </div>
    </div>

    {{-- Bagian 2: Evaluasi Status & Penyesuaian Batas per Kategori --}}
    <div class="glass-card overflow-hidden">
        <div class="px-6 py-4 border-b border-blue-100/70 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h2 class="text-base font-semibold text-slate-900 dark:text-white">
                    Status Anggaran {{ $selectedMonthLabel }} &amp; Penyesuaian {{ $nextMonthLabel }}
                </h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Batas {{ $nextMonthLabel }} dihitung adaptif (50% batas sebelumnya + 50% realisasi {{ $selectedMonthLabel }}) dan disimpan otomatis ke tabel anggaran.
                </p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-blue-50/70 dark:bg-slate-800/80 border-b border-blue-100 dark:border-slate-700 text-xs uppercase tracking-wider text-slate-600 dark:text-slate-300">
                    <tr>
                        <th class="px-5 py-3.5 font-semibold">Kategori</th>
                        <th class="px-5 py-3.5 font-semibold text-right">Batas {{ $selectedMonthLabel }}</th>
                        <th class="px-5 py-3.5 font-semibold text-right">Realisasi</th>
                        <th class="px-5 py-3.5 font-semibold">Pemakaian</th>
                        <th class="px-5 py-3.5 font-semibold text-center">Status</th>
                        <th class="px-5 py-3.5 font-semibold text-right">Batas {{ $nextMonthLabel }}</th>
                        <th class="px-5 py-3.5 font-semibold">Saran Sederhana</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse ($items as $item)
                        <tr class="hover:bg-blue-50/40 dark:hover:bg-slate-800/60 transition-colors align-top">
                            <td class="px-5 py-4 font-semibold text-slate-800 dark:text-slate-200 whitespace-nowrap">
                                {{ $item['name'] }}
                            </td>
                            <td class="px-5 py-4 text-right text-slate-600 dark:text-slate-400 whitespace-nowrap">
                                {{ \App\Support\Format::rupiah($item['current_limit']) }}
                            </td>
                            <td class="px-5 py-4 text-right font-semibold text-slate-900 dark:text-white whitespace-nowrap">
                                {{ \App\Support\Format::rupiah($item['actual']) }}
                            </td>
                            <td class="px-5 py-4 min-w-[140px]">
                                <div class="flex items-center justify-between text-xs mb-1">
                                    <span class="font-semibold text-slate-700 dark:text-slate-300">{{ number_format($item['ratio'], 1, ',', '.') }}%</span>
                                </div>
                                <div class="h-2 w-full rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                                    <div
                                        class="h-full rounded-full {{ $item['status']['bar_class'] }}"
                                        style="width: {{ min(100, $item['ratio']) }}%"
                                    ></div>
                                </div>
                            </td>
                            <td class="px-5 py-4 text-center whitespace-nowrap">
                                <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $item['status']['badge_class'] }}">
                                    {{ $item['status']['label'] }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                <span class="block font-bold text-blue-700 dark:text-blue-400">{{ \App\Support\Format::rupiah($item['next_limit']) }}</span>
                                <span class="block text-[11px] {{ $item['limit_delta'] >= 0 ? 'text-slate-500 dark:text-slate-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                                    {{ \App\Support\Format::rupiah($item['limit_delta'], true) }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-xs text-slate-600 dark:text-slate-300 min-w-[240px]">
                                {{ $item['advice'] }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-slate-400 dark:text-slate-500">
                                Belum ada data pengeluaran untuk dievaluasi.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
