@extends('layouts.app')

@section('title', 'Adaptability')

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-2 rounded-full border border-blue-200 dark:border-blue-800 bg-blue-50/80 dark:bg-blue-950/60 px-3 py-0.5 text-[11px] font-semibold text-blue-700 dark:text-blue-300 mb-2">
                <span>Business Intelligence Adaptif &bull; Komponen 3: Adaptability</span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Adaptability (Re-budgeting Otomatis)</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                Simulasikan pengeluaran tak terduga. Sistem mengunci seluruh <span class="font-semibold text-indigo-700 dark:text-indigo-300">Biaya Tetap (Fixed Cost)</span>
                dan menghitung ulang porsi <span class="font-semibold text-slate-700 dark:text-slate-200">Biaya Fleksibel</span> secara otomatis sesuai proporsi kebiasaan harian.
            </p>
        </div>

        <a href="{{ route('categories.index') }}" class="btn-secondary text-xs shrink-0">
            Atur Kategori Biaya Tetap &rarr;
        </a>
    </div>

    {{-- Form Input Skenario Pengeluaran Tak Terduga --}}
    <form method="GET" action="{{ route('analytics.adaptive') }}" class="glass-card p-6 space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
            <div>
                <label for="batas_pengeluaran" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">
                    Batas Pengeluaran Awal (Rp)
                </label>
                <input
                    id="batas_pengeluaran"
                    type="number"
                    name="batas_pengeluaran"
                    min="0"
                    step="50000"
                    value="{{ $rebudgeting['initialSpendingLimit'] }}"
                    required
                    class="input-field font-semibold"
                >
                <p class="mt-1 text-[11px] text-slate-400 dark:text-slate-500">
                    Default dari Optimasi: {{ \App\Support\Format::rupiah($rebudgeting['defaultInitialLimit']) }}
                </p>
            </div>

            <div>
                <label for="pengeluaran_tak_terduga" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">
                    Pengeluaran Tak Terduga (Rp)
                </label>
                <input
                    id="pengeluaran_tak_terduga"
                    type="number"
                    name="pengeluaran_tak_terduga"
                    min="0"
                    step="25000"
                    value="{{ $rebudgeting['unexpectedExpense'] }}"
                    required
                    class="input-field font-semibold"
                >
                <p class="mt-1 text-[11px] text-slate-400 dark:text-slate-500">
                    Contoh: servis motor, obat, kebutuhan mendadak
                </p>
            </div>

            <div>
                <label for="keterangan_tak_terduga" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">
                    Keterangan (Opsional)
                </label>
                <input
                    id="keterangan_tak_terduga"
                    type="text"
                    name="keterangan_tak_terduga"
                    value="{{ $rebudgeting['unexpectedNote'] ?? '' }}"
                    placeholder="Contoh: Dana darurat servis laptop"
                    class="input-field"
                >
                <p class="mt-1 text-[11px] text-slate-400 dark:text-slate-500">&nbsp;</p>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-blue-100/70 dark:border-slate-800">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <span class="font-medium text-slate-500 dark:text-slate-400">Preset Tak Terduga:</span>
                @foreach ([100000, 250000, 500000] as $preset)
                    <a
                        href="{{ route('analytics.adaptive', ['batas_pengeluaran' => $rebudgeting['initialSpendingLimit'], 'pengeluaran_tak_terduga' => $preset]) }}"
                        class="btn-secondary py-1.5 px-3 text-xs {{ $rebudgeting['unexpectedExpense'] === $preset ? 'bg-blue-50 dark:bg-blue-950/60 border-blue-400 dark:border-blue-500 text-blue-700 dark:text-blue-300 font-semibold' : '' }}"
                    >
                        {{ \App\Support\Format::rupiah($preset) }}
                    </a>
                @endforeach
                <a
                    href="{{ route('analytics.adaptive') }}"
                    class="btn-secondary py-1.5 px-3 text-xs"
                >
                    Reset
                </a>
            </div>
            <button type="submit" class="btn-primary">Hitung Re-budgeting Otomatis</button>
        </div>
    </form>

    {{-- 4 Kartu Alur Perhitungan Re-budgeting --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="glass-card card-hover p-5">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">1. Anggaran Awal</span>
            <p class="mt-2 text-xl font-bold text-slate-900 dark:text-white">{{ \App\Support\Format::rupiah($rebudgeting['initialSpendingLimit']) }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Batas pengeluaran maksimum</p>
        </div>

        <div class="glass-card card-hover p-5 border-amber-200/80 dark:border-amber-800/70">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-amber-700 dark:text-amber-400">2. Pengeluaran Tak Terduga</span>
            <p class="mt-2 text-xl font-bold text-amber-700 dark:text-amber-300">&minus; {{ \App\Support\Format::rupiah($rebudgeting['unexpectedExpense']) }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                Sisa baru: <span class="font-semibold text-slate-700 dark:text-slate-200">{{ \App\Support\Format::rupiah($rebudgeting['remainingAfterUnexpected']) }}</span>
            </p>
        </div>

        <div class="glass-card card-hover p-5 border-indigo-200/80 dark:border-indigo-800/70">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-indigo-700 dark:text-indigo-300">3. Biaya Tetap Dikunci</span>
            <p class="mt-2 text-xl font-bold text-indigo-700 dark:text-indigo-300">&minus; {{ \App\Support\Format::rupiah($rebudgeting['totalFixedCost']) }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Utuh &amp; tidak ikut dipotong</p>
        </div>

        <div class="glass-card card-hover p-5 {{ $rebudgeting['isFeasible'] ? 'bg-gradient-to-br from-blue-600 to-blue-700 text-white border-blue-200 dark:border-blue-500/40' : 'bg-rose-50 dark:bg-rose-950/60 border-rose-200 dark:border-rose-800 text-rose-900 dark:text-rose-200' }}">
            <span class="text-[11px] font-semibold uppercase tracking-wider {{ $rebudgeting['isFeasible'] ? 'text-blue-100' : 'text-rose-600 dark:text-rose-400' }}">
                4. Sisa Dana Fleksibel
            </span>
            <p class="mt-2 text-xl font-bold {{ $rebudgeting['isFeasible'] ? 'text-white' : 'text-rose-700 dark:text-rose-300' }}">
                {{ \App\Support\Format::rupiah($rebudgeting['remainingForVariable']) }}
            </p>
            <p class="mt-1 text-xs {{ $rebudgeting['isFeasible'] ? 'text-blue-100' : 'text-rose-600 dark:text-rose-400' }}">
                Dibagi proporsional ke kategori fleksibel
            </p>
        </div>
    </div>

    {{-- Banner Status Re-budgeting --}}
    @if (! $rebudgeting['isFeasible'])
        <div class="rounded-2xl border border-rose-200 dark:border-rose-800/70 bg-rose-50/90 dark:bg-rose-950/50 p-5 text-rose-900 dark:text-rose-200">
            <h2 class="text-sm font-bold text-rose-800 dark:text-rose-200">Anggaran Tidak Mencukupi untuk Biaya Tetap</h2>
            <p class="mt-1 text-sm text-rose-700 dark:text-rose-300">{{ $rebudgeting['message'] }}</p>
        </div>
    @elseif ($rebudgeting['unexpectedExpense'] > 0)
        <div class="rounded-2xl border border-emerald-200 dark:border-emerald-800/70 bg-emerald-50/90 dark:bg-emerald-950/50 p-5 text-emerald-900 dark:text-emerald-200">
            <h2 class="text-sm font-bold text-emerald-800 dark:text-emerald-200">
                Re-budgeting Adaptability Aktif
                @if ($rebudgeting['unexpectedNote'])
                    &mdash; {{ $rebudgeting['unexpectedNote'] }}
                @endif
            </h2>
            <p class="mt-1 text-sm text-emerald-800 dark:text-emerald-300">{{ $rebudgeting['message'] }}</p>
        </div>
    @else
        <div class="rounded-2xl border border-blue-200 dark:border-blue-800/70 bg-blue-50/80 dark:bg-blue-950/50 p-5 text-blue-900 dark:text-blue-200">
            <h2 class="text-sm font-bold text-blue-800 dark:text-blue-200">Siap Disimulasikan</h2>
            <p class="mt-1 text-sm text-blue-800 dark:text-blue-300">{{ $rebudgeting['message'] }}</p>
        </div>
    @endif

    {{-- Tabel Perbandingan Anggaran Awal vs Hasil Re-budgeting Terbaru --}}
    <div class="glass-card overflow-hidden">
        <div class="px-6 py-4 border-b border-blue-100/70 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold text-slate-900 dark:text-white">
                    Perbandingan Anggaran Awal vs Hasil Re-budgeting ({{ $rebudgeting['nextMonth']['label'] }})
                </h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Biaya Tetap dikunci 100% utuh; kategori fleksibel disesuaikan otomatis sesuai persentase kebiasaan harian.
                </p>
            </div>

            @auth
                @if ($rebudgeting['isFeasible'] && count($rebudgeting['allItems']) > 0)
                    <form method="POST" action="{{ route('analytics.adaptive.apply') }}">
                        @csrf
                        <input type="hidden" name="batas_pengeluaran" value="{{ $rebudgeting['initialSpendingLimit'] }}">
                        <input type="hidden" name="pengeluaran_tak_terduga" value="{{ $rebudgeting['unexpectedExpense'] }}">
                        <input type="hidden" name="keterangan_tak_terduga" value="{{ $rebudgeting['unexpectedNote'] ?? '' }}">
                        <button type="submit" class="btn-secondary text-xs">
                            Simpan Re-budgeting ke Anggaran {{ $rebudgeting['nextMonth']['short_label'] }}
                        </button>
                    </form>
                @endif
            @endauth
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-blue-50/70 dark:bg-slate-800/80 border-b border-blue-100 dark:border-slate-700 text-xs uppercase tracking-wider text-slate-600 dark:text-slate-300">
                    <tr>
                        <th class="px-5 py-3.5 font-semibold">Kategori</th>
                        <th class="px-5 py-3.5 font-semibold">Sifat Biaya</th>
                        <th class="px-5 py-3.5 font-semibold text-right">Porsi Kebiasaan</th>
                        <th class="px-5 py-3.5 font-semibold text-right">Anggaran Awal</th>
                        <th class="px-5 py-3.5 font-semibold text-right">Hasil Re-budgeting</th>
                        <th class="px-5 py-3.5 font-semibold text-right">Penyesuaian</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse ($rebudgeting['allItems'] as $row)
                        <tr class="hover:bg-blue-50/40 dark:hover:bg-slate-800/60 transition-colors {{ $row['is_fixed'] ? 'bg-indigo-50/30 dark:bg-indigo-950/20' : '' }}">
                            <td class="px-5 py-3.5 font-semibold text-slate-800 dark:text-slate-200 whitespace-nowrap">
                                {{ $row['name'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                @if ($row['is_fixed'])
                                    <span class="inline-flex items-center rounded-full bg-indigo-50 dark:bg-indigo-950/60 px-2.5 py-0.5 text-[11px] font-semibold text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800/70">
                                        Biaya Tetap (Terkunci)
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-slate-100 dark:bg-slate-800 px-2.5 py-0.5 text-[11px] font-medium text-slate-600 dark:text-slate-300">
                                        Biaya Fleksibel
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right text-slate-500 dark:text-slate-400">
                                {{ $row['is_fixed'] ? 'Terkunci' : number_format($row['share_percent'], 1, ',', '.') . '%' }}
                            </td>
                            <td class="px-5 py-3.5 text-right text-slate-700 dark:text-slate-300 whitespace-nowrap">
                                {{ \App\Support\Format::rupiah($row['initial_limit']) }}
                            </td>
                            <td class="px-5 py-3.5 text-right font-bold whitespace-nowrap {{ $row['is_fixed'] ? 'text-indigo-700 dark:text-indigo-300' : 'text-blue-700 dark:text-blue-400' }}">
                                {{ \App\Support\Format::rupiah($row['rebudgeted_limit']) }}
                            </td>
                            <td class="px-5 py-3.5 text-right font-semibold whitespace-nowrap {{ $row['difference'] < 0 ? 'text-rose-600 dark:text-rose-400' : ($row['difference'] > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400 dark:text-slate-500') }}">
                                {{ $row['is_fixed'] ? 'Utuh (Rp 0)' : \App\Support\Format::rupiah($row['difference'], true) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-slate-400 dark:text-slate-500">
                                Belum ada kategori pengeluaran yang dapat dialokasikan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if (count($rebudgeting['allItems']) > 0)
                    <tfoot class="bg-blue-50/50 dark:bg-slate-800/80 border-t border-blue-100 dark:border-slate-700 font-bold text-slate-900 dark:text-white">
                        <tr>
                            <td class="px-5 py-3.5" colspan="3">
                                Total Alokasi Kategori (Biaya Tetap + Fleksibel)
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                {{ \App\Support\Format::rupiah($rebudgeting['initialSpendingLimit']) }}
                            </td>
                            <td class="px-5 py-3.5 text-right text-blue-700 dark:text-blue-400 whitespace-nowrap">
                                {{ \App\Support\Format::rupiah($rebudgeting['isFeasible'] ? $rebudgeting['remainingAfterUnexpected'] : $rebudgeting['totalFixedCost']) }}
                            </td>
                            <td class="px-5 py-3.5 text-right text-amber-700 dark:text-amber-300 whitespace-nowrap">
                                &minus; {{ \App\Support\Format::rupiah($rebudgeting['unexpectedExpense']) }} (Tak Terduga)
                            </td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

    {{-- Bagian 2: Pembaruan Metode Prediksi & Evaluasi Realisasi Historis --}}
    <div class="pt-2 space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="text-lg font-bold tracking-tight text-slate-900 dark:text-white">Evaluasi Historis &amp; Kalibrasi Prediksi</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Memantau realisasi bulan berjalan sekaligus memperbarui metode prediksi terbaik otomatis saat transaksi baru masuk.
                </p>
            </div>

            @if (count($availableMonths) > 0)
                <form method="GET" action="{{ route('analytics.adaptive') }}" class="flex items-center gap-2">
                    <input type="hidden" name="batas_pengeluaran" value="{{ $rebudgeting['initialSpendingLimit'] }}">
                    <input type="hidden" name="pengeluaran_tak_terduga" value="{{ $rebudgeting['unexpectedExpense'] }}">
                    <input type="hidden" name="keterangan_tak_terduga" value="{{ $rebudgeting['unexpectedNote'] ?? '' }}">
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

        {{-- Pembaruan Metode Prediksi Otomatis --}}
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
                    <h3 class="mt-2 text-base font-bold text-slate-900 dark:text-white">
                        Metode Prediksi Terbaik: {{ $prediction['metrics']['best_method_label'] }}
                    </h3>
                    <p class="mt-1 text-xs sm:text-sm text-slate-600 dark:text-slate-300">
                        Setiap ada transaksi baru, MAE dan MAPE dihitung ulang otomatis untuk memilih metode prediksi paling akurat.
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

        {{-- Tabel Evaluasi Historis per Kategori --}}
        <div class="glass-card overflow-hidden">
            <div class="px-6 py-4 border-b border-blue-100/70 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h3 class="text-base font-semibold text-slate-900 dark:text-white">
                        Status Realisasi {{ $selectedMonthLabel }}
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Aman ({{ $summaryCounts['aman'] }}), Waspada ({{ $summaryCounts['waspada'] }}), Melebihi ({{ $summaryCounts['melebihi'] }}).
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
                            <th class="px-5 py-3.5 font-semibold">Saran</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse ($items as $item)
                            <tr class="hover:bg-blue-50/40 dark:hover:bg-slate-800/60 transition-colors align-top">
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <span class="font-semibold text-slate-800 dark:text-slate-200">{{ $item['name'] }}</span>
                                    @if ($item['is_fixed'])
                                        <span class="ml-1 rounded-full bg-indigo-50 dark:bg-indigo-950/60 px-2 py-0.5 text-[10px] font-semibold text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800/70">Tetap</span>
                                    @endif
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
                                <td class="px-5 py-4 text-xs text-slate-600 dark:text-slate-300 min-w-[240px]">
                                    {{ $item['advice'] }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-10 text-center text-slate-400 dark:text-slate-500">
                                    Belum ada data pengeluaran untuk dievaluasi.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
