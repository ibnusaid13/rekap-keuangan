@extends('layouts.app')

@section('title', 'Prediksi Pengeluaran')

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Prediksi Pengeluaran Bulanan</h1>
            <p class="mt-1 text-sm text-slate-500">
                Perbandingan metode <span class="font-semibold text-slate-700">Regresi Linear</span> dan
                <span class="font-semibold text-slate-700">Moving Average 3 Bulan</span> menggunakan data bulan yang sudah lengkap.
            </p>
        </div>

        <div class="inline-flex items-center gap-2 rounded-2xl border border-blue-200 bg-blue-50/80 px-4 py-2 text-xs font-semibold text-blue-800">
            <span>Metode Error Terkecil:</span>
            <span class="rounded-lg bg-blue-600 px-2.5 py-0.5 text-white">{{ $metrics['best_method_label'] }}</span>
        </div>
    </div>

    {{-- Status Kelengkapan Data Bulanan --}}
    <div class="glass-card p-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-3">
            <h2 class="text-sm font-semibold text-slate-900">Status Kelengkapan Data Bulanan</h2>
            <span class="text-xs text-slate-500">Bulan berjalan otomatis ditandai belum lengkap agar tidak merusak perhitungan.</span>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            @foreach ($allMonths as $m)
                <div class="rounded-xl border p-3 {{ $m['is_complete'] ? 'border-blue-100 bg-blue-50/40' : 'border-amber-200 bg-amber-50/70' }}">
                    <div class="flex items-center justify-between gap-1">
                        <span class="text-xs font-semibold text-slate-800">{{ $m['short_label'] }}</span>
                        @if ($m['is_complete'])
                            <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-semibold text-emerald-700">Lengkap</span>
                        @else
                            <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-800">Belum Lengkap</span>
                        @endif
                    </div>
                    <p class="mt-1.5 text-sm font-bold text-slate-900">{{ \App\Support\Format::rupiah($m['expense']) }}</p>
                </div>
            @endforeach
        </div>
    </div>

    {{-- 2 Kartu Perbandingan Metode + MAE & MAPE --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        {{-- Kartu Regresi Linear --}}
        @php
            $isLinearBest = $metrics['best_method'] === 'linear_regression';
        @endphp
        <div class="glass-card card-hover p-6 {{ $isLinearBest ? 'ring-2 ring-blue-500 border-blue-300' : '' }}">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <span class="text-xs font-semibold uppercase tracking-wider text-blue-600">Metode 1</span>
                    <h2 class="text-lg font-bold text-slate-900">Regresi Linear</h2>
                    <p class="text-xs text-slate-500">Persamaan tren: <code class="font-semibold text-slate-700">y = a + bx</code></p>
                </div>
                @if ($isLinearBest)
                    <span class="inline-flex items-center rounded-full bg-blue-600 px-3 py-1 text-xs font-semibold text-white shadow-xs">
                        Error Terkecil
                    </span>
                @endif
            </div>

            <div class="mt-5 rounded-xl bg-blue-50/60 border border-blue-100 p-4">
                <span class="text-xs text-slate-500">Prediksi {{ $nextMonth['label'] }}</span>
                <p class="mt-1 text-2xl font-bold text-slate-900">{{ \App\Support\Format::rupiah($nextForecast['linear']) }}</p>
            </div>

            <div class="mt-4 grid grid-cols-2 gap-3 text-sm">
                <div class="rounded-xl border border-slate-100 bg-white/80 p-3">
                    <span class="block text-xs text-slate-500">MAE (Rata-rata Error)</span>
                    <span class="mt-0.5 block font-bold text-slate-900">{{ \App\Support\Format::rupiah($metrics['linear']['mae']) }}</span>
                </div>
                <div class="rounded-xl border border-slate-100 bg-white/80 p-3">
                    <span class="block text-xs text-slate-500">MAPE (Persentase Error)</span>
                    <span class="mt-0.5 block font-bold text-slate-900">{{ number_format($metrics['linear']['mape'], 2, ',', '.') }}%</span>
                </div>
            </div>
        </div>

        {{-- Kartu Moving Average 3 Bulan --}}
        @php
            $isMaBest = $metrics['best_method'] === 'moving_average';
        @endphp
        <div class="glass-card card-hover p-6 {{ $isMaBest ? 'ring-2 ring-blue-500 border-blue-300' : '' }}">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <span class="text-xs font-semibold uppercase tracking-wider text-sky-600">Metode 2</span>
                    <h2 class="text-lg font-bold text-slate-900">Moving Average 3 Bulan</h2>
                    <p class="text-xs text-slate-500">Rata-rata pengeluaran 3 bulan lengkap sebelumnya</p>
                </div>
                @if ($isMaBest)
                    <span class="inline-flex items-center rounded-full bg-blue-600 px-3 py-1 text-xs font-semibold text-white shadow-xs">
                        Error Terkecil
                    </span>
                @endif
            </div>

            <div class="mt-5 rounded-xl bg-sky-50/70 border border-sky-100 p-4">
                <span class="text-xs text-slate-500">Prediksi {{ $nextMonth['label'] }}</span>
                <p class="mt-1 text-2xl font-bold text-slate-900">{{ \App\Support\Format::rupiah($nextForecast['moving_average']) }}</p>
            </div>

            <div class="mt-4 grid grid-cols-2 gap-3 text-sm">
                <div class="rounded-xl border border-slate-100 bg-white/80 p-3">
                    <span class="block text-xs text-slate-500">MAE (Rata-rata Error)</span>
                    <span class="mt-0.5 block font-bold text-slate-900">{{ \App\Support\Format::rupiah($metrics['moving_average']['mae']) }}</span>
                </div>
                <div class="rounded-xl border border-slate-100 bg-white/80 p-3">
                    <span class="block text-xs text-slate-500">MAPE (Persentase Error)</span>
                    <span class="mt-0.5 block font-bold text-slate-900">{{ number_format($metrics['moving_average']['mape'], 2, ',', '.') }}%</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Satu Grafik Perbandingan --}}
    <div class="glass-card card-hover p-6">
        <div class="mb-4">
            <h2 class="text-base font-semibold text-slate-900">Grafik Perbandingan Aktual vs Prediksi</h2>
            <p class="text-xs text-slate-500">
                Pengujian dilakukan pada bulan yang sama dengan hanya memakai data bulan sebelumnya.
            </p>
        </div>
        <div class="relative h-72">
            <canvas id="predictionChart"></canvas>
        </div>
    </div>

    {{-- Tabel Aktual vs Prediksi --}}
    <div class="glass-card overflow-hidden">
        <div class="px-6 py-4 border-b border-blue-100/70">
            <h2 class="text-base font-semibold text-slate-900">Tabel Uji Aktual vs Prediksi</h2>
            <p class="text-xs text-slate-500">Evaluasi walk-forward pada bulan yang memiliki minimal 3 bulan data lengkap sebelumnya.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-blue-50/70 border-b border-blue-100 text-xs uppercase tracking-wider text-slate-600">
                    <tr>
                        <th class="px-5 py-3.5 font-semibold">Bulan Uji</th>
                        <th class="px-5 py-3.5 font-semibold text-right">Aktual</th>
                        <th class="px-5 py-3.5 font-semibold text-right">Regresi Linear</th>
                        <th class="px-5 py-3.5 font-semibold text-right">Error Regresi</th>
                        <th class="px-5 py-3.5 font-semibold text-right">Moving Avg (3 Bln)</th>
                        <th class="px-5 py-3.5 font-semibold text-right">Error Moving Avg</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($evaluations as $ev)
                        <tr class="hover:bg-blue-50/40 transition-colors">
                            <td class="px-5 py-3.5 font-medium text-slate-800">{{ $ev['label'] }}</td>
                            <td class="px-5 py-3.5 text-right font-semibold text-slate-900">{{ \App\Support\Format::rupiah($ev['actual']) }}</td>
                            <td class="px-5 py-3.5 text-right text-slate-700">{{ \App\Support\Format::rupiah($ev['linear_pred']) }}</td>
                            <td class="px-5 py-3.5 text-right text-xs text-slate-600">
                                {{ \App\Support\Format::rupiah($ev['linear_error']) }}
                                <span class="text-slate-400">({{ number_format($ev['linear_ape'], 2, ',', '.') }}%)</span>
                            </td>
                            <td class="px-5 py-3.5 text-right text-slate-700">{{ \App\Support\Format::rupiah($ev['ma_pred']) }}</td>
                            <td class="px-5 py-3.5 text-right text-xs text-slate-600">
                                {{ \App\Support\Format::rupiah($ev['ma_error']) }}
                                <span class="text-slate-400">({{ number_format($ev['ma_ape'], 2, ',', '.') }}%)</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-slate-400">
                                Minimal dibutuhkan 4 bulan lengkap untuk melakukan pengujian kedua metode.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Rumus & Langkah Hitung Singkat --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        {{-- Langkah Hitung Regresi Linear --}}
        <div class="glass-card card-hover p-6 space-y-3">
            <h2 class="text-base font-semibold text-slate-900">Rumus &amp; Langkah Hitung: Regresi Linear</h2>
            <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3.5 text-xs text-slate-700 space-y-1">
                <p><span class="font-semibold">Rumus garis tren:</span> <code>y = a + b &middot; x</code></p>
                <p><span class="font-semibold">Kemiringan (b):</span> <code>&Sigma;(x - x&#772;)(y - y&#772;) / &Sigma;(x - x&#772;)&sup2;</code></p>
                <p><span class="font-semibold">Konstanta (a):</span> <code>y&#772; - b &middot; x&#772;</code></p>
            </div>
            <ol class="list-decimal list-inside space-y-1.5 text-sm text-slate-600">
                <li>
                    Jumlah bulan lengkap: <span class="font-semibold text-slate-800">{{ $calculationSteps['linear']['n'] }} bulan</span>
                    (urutan x = 1 s.d. {{ $calculationSteps['linear']['n'] }}).
                </li>
                <li>
                    Rata-rata urutan bulan (<code class="text-xs">x&#772;</code>) =
                    <span class="font-semibold text-slate-800">{{ number_format($calculationSteps['linear']['mean_x'], 2, ',', '.') }}</span>,
                    rata-rata pengeluaran (<code class="text-xs">y&#772;</code>) =
                    <span class="font-semibold text-slate-800">{{ \App\Support\Format::rupiah($calculationSteps['linear']['mean_y']) }}</span>.
                </li>
                <li>
                    Didapat <code class="text-xs">b</code> =
                    <span class="font-semibold text-slate-800">{{ \App\Support\Format::rupiah($calculationSteps['linear']['b']) }}</span>
                    dan <code class="text-xs">a</code> =
                    <span class="font-semibold text-slate-800">{{ \App\Support\Format::rupiah($calculationSteps['linear']['a']) }}</span>.
                </li>
                <li>
                    Untuk {{ $nextMonth['label'] }} (<code class="text-xs">x = {{ $calculationSteps['linear']['next_x'] }}</code>):
                    <span class="font-semibold text-blue-700">{{ \App\Support\Format::rupiah($nextForecast['linear']) }}</span>.
                </li>
            </ol>
        </div>

        {{-- Langkah Hitung Moving Average 3 Bulan --}}
        <div class="glass-card card-hover p-6 space-y-3">
            <h2 class="text-base font-semibold text-slate-900">Rumus &amp; Langkah Hitung: Moving Average 3 Bulan</h2>
            <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3.5 text-xs text-slate-700 space-y-1">
                <p><span class="font-semibold">Rumus:</span> <code>MA&#8323; = (y&#8348;&#8315;&#8322; + y&#8348;&#8315;&#8321; + y&#8348;) / 3</code></p>
                <p><span class="font-semibold">Evaluasi Error:</span> <code>MAE = rata-rata |Aktual - Prediksi|</code>, <code>MAPE = rata-rata (|Aktual - Prediksi| / Aktual) &times; 100%</code></p>
            </div>
            <ol class="list-decimal list-inside space-y-1.5 text-sm text-slate-600">
                <li>
                    Ambil 3 bulan lengkap terakhir:
                    <span class="font-semibold text-slate-800">
                        {{ collect($calculationSteps['moving_average']['window_months'])->pluck('short_label')->implode(', ') }}
                    </span>.
                </li>
                <li>
                    Rincian nominal:
                    @foreach ($calculationSteps['moving_average']['window_months'] as $wm)
                        <span class="font-medium text-slate-800">{{ $wm['short_label'] }} ({{ \App\Support\Format::rupiah($wm['expense']) }})</span>@if (!$loop->last) + @endif
                    @endforeach
                </li>
                <li>
                    Total 3 bulan =
                    <span class="font-semibold text-slate-800">{{ \App\Support\Format::rupiah($calculationSteps['moving_average']['sum']) }}</span>.
                </li>
                <li>
                    Dibagi {{ count($calculationSteps['moving_average']['window_months']) }} =
                    <span class="font-semibold text-blue-700">{{ \App\Support\Format::rupiah($nextForecast['moving_average']) }}</span>
                    untuk {{ $nextMonth['label'] }}.
                </li>
            </ol>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const chartData = @js($chart);
    const canvas = document.getElementById('predictionChart');
    if (!canvas || !window.Chart) return;

    const formatRp = (val) => 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(val));

    new window.Chart(canvas.getContext('2d'), {
        type: 'line',
        data: {
            labels: chartData.labels,
            datasets: [
                {
                    label: 'Aktual',
                    data: chartData.actual,
                    borderColor: '#0f172a',
                    backgroundColor: '#0f172a',
                    borderWidth: 2.5,
                    tension: 0.25,
                    pointRadius: 4,
                    spanGaps: false,
                },
                {
                    label: 'Regresi Linear',
                    data: chartData.linear,
                    borderColor: '#2563eb',
                    backgroundColor: '#2563eb',
                    borderDash: [6, 4],
                    borderWidth: 2,
                    tension: 0.25,
                    pointRadius: 4,
                    spanGaps: false,
                },
                {
                    label: 'Moving Average 3 Bulan',
                    data: chartData.moving_average,
                    borderColor: '#0ea5e9',
                    backgroundColor: '#0ea5e9',
                    borderWidth: 2.5,
                    tension: 0.25,
                    pointRadius: 4,
                    spanGaps: false,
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
                        label: (ctx) => ctx.raw !== null ? `${ctx.dataset.label}: ${formatRp(ctx.raw)}` : null,
                    },
                },
            },
            scales: {
                y: {
                    beginAtZero: false,
                    grid: { color: 'rgba(148, 163, 184, 0.15)' },
                    ticks: {
                        callback: (val) => formatRp(val),
                    },
                },
                x: {
                    grid: { display: false },
                },
            },
        },
    });
});
</script>
@endpush
