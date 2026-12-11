@extends('layouts.app')

@section('title', 'Optimasi Anggaran')

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-2 rounded-full border border-blue-200 dark:border-blue-800 bg-blue-50/80 dark:bg-blue-950/60 px-3 py-0.5 text-[11px] font-semibold text-blue-700 dark:text-blue-300 mb-2">
                <span>Business Intelligence Adaptif &bull; Komponen 2: Optimasi</span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Optimasi Target Tabungan</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                Komponen ke-2 <span class="font-semibold text-slate-700 dark:text-slate-200">Business Intelligence Adaptif</span> untuk <span class="font-semibold text-blue-700 dark:text-blue-400">{{ $nextMonth['label'] }}</span>.
                <span class="font-semibold text-indigo-700 dark:text-indigo-300">Biaya Tetap (Fixed Cost)</span> dikunci utuh, sedangkan sisa dana dibagi ke kategori <span class="font-semibold text-slate-700 dark:text-slate-200">Biaya Fleksibel</span>.
            </p>
        </div>
        <a href="{{ route('analytics.adaptive') }}" class="btn-secondary text-xs shrink-0">
            Uji Pengeluaran Tak Terduga (Adaptability) &rarr;
        </a>
    </div>

    {{-- Form Target Tabungan --}}
    <form method="GET" action="{{ route('analytics.optimization') }}" class="glass-card p-6">
        <div class="flex flex-col md:flex-row md:items-end gap-4">
            <div class="flex-1">
                <label for="target_tabungan" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">
                    Target Tabungan {{ $nextMonth['label'] }} (Rp)
                </label>
                <input
                    id="target_tabungan"
                    type="number"
                    name="target_tabungan"
                    min="0"
                    step="50000"
                    value="{{ $targetSavings }}"
                    required
                    class="input-field text-base font-semibold"
                >
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @foreach ([500000, 1000000, 1500000, 2000000] as $preset)
                    <a
                        href="{{ route('analytics.optimization', ['target_tabungan' => $preset]) }}"
                        class="btn-secondary py-2 px-3 text-xs {{ $targetSavings === $preset ? 'bg-blue-50 dark:bg-blue-950/60 border-blue-400 dark:border-blue-500 text-blue-700 dark:text-blue-300 font-semibold' : '' }}"
                    >
                        {{ \App\Support\Format::rupiah($preset) }}
                    </a>
                @endforeach
                <button type="submit" class="btn-primary">Hitung Optimasi</button>
            </div>
        </div>
    </form>

    {{-- 4 Kartu Ringkasan Rumus (Termasuk Pemisahan Biaya Tetap vs Fleksibel) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="glass-card card-hover p-5">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Prediksi Pemasukan</span>
            <p class="mt-2 text-xl font-bold text-slate-900 dark:text-white">{{ \App\Support\Format::rupiah($predictedIncome) }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Rata-rata 3 bulan lengkap</p>
        </div>

        <div class="glass-card card-hover p-5">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Batas Pengeluaran Maks.</span>
            <p class="mt-2 text-xl font-bold text-blue-700 dark:text-blue-400">{{ \App\Support\Format::rupiah($spendingLimit) }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Pemasukan &minus; Target {{ \App\Support\Format::rupiah($targetSavings) }}</p>
        </div>

        <div class="glass-card card-hover p-5 border-indigo-200/80 dark:border-indigo-800/70">
            <span class="text-xs font-semibold uppercase tracking-wider text-indigo-700 dark:text-indigo-300">Biaya Tetap (Terkunci)</span>
            <p class="mt-2 text-xl font-bold text-slate-900 dark:text-white">{{ \App\Support\Format::rupiah($totalFixedCost) }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Tidak dipotong / diubah porsinya</p>
        </div>

        <div class="glass-card card-hover p-5 {{ $isFeasible ? 'bg-gradient-to-br from-blue-600 to-blue-700 text-white border-blue-200 dark:border-blue-500/40' : 'bg-rose-50 dark:bg-rose-950/60 border-rose-200 dark:border-rose-800 text-rose-900 dark:text-rose-200' }}">
            <span class="text-xs font-semibold uppercase tracking-wider {{ $isFeasible ? 'text-blue-100' : 'text-rose-600 dark:text-rose-400' }}">
                Sisa Dana Fleksibel
            </span>
            <p class="mt-2 text-xl font-bold {{ $isFeasible ? 'text-white' : 'text-rose-700 dark:text-rose-300' }}">
                {{ \App\Support\Format::rupiah($availableForVariable) }}
            </p>
            <p class="mt-1 text-xs {{ $isFeasible ? 'text-blue-100' : 'text-rose-600 dark:text-rose-400' }}">
                Batas Maksimal &minus; Biaya Tetap
            </p>
        </div>
    </div>

    {{-- Pesan Status Kelayakan Target --}}
    @if (! $isFeasible)
        <div class="rounded-2xl border border-rose-200 dark:border-rose-800/70 bg-rose-50/90 dark:bg-rose-950/50 p-5 text-rose-900 dark:text-rose-200">
            <h2 class="text-base font-bold text-rose-800 dark:text-rose-200">Target Tabungan Tidak Mungkin Tercapai</h2>
            <p class="mt-1 text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p>
        </div>
    @elseif ($needsEssentialCut)
        <div class="rounded-2xl border border-amber-200 dark:border-amber-800/70 bg-amber-50/90 dark:bg-amber-950/50 p-5 text-amber-900 dark:text-amber-200">
            <h2 class="text-sm font-bold text-amber-800 dark:text-amber-200">Perlu Penghematan Ketat</h2>
            <p class="mt-1 text-sm text-amber-800 dark:text-amber-300">{{ $message }}</p>
        </div>
    @else
        <div class="rounded-2xl border border-blue-200 dark:border-blue-800/70 bg-blue-50/80 dark:bg-blue-950/50 p-5 text-blue-900 dark:text-blue-200">
            <h2 class="text-sm font-bold text-blue-800 dark:text-blue-200">Simulasi Tersedia</h2>
            <p class="mt-1 text-sm text-blue-800 dark:text-blue-300">{{ $message }}</p>
        </div>
    @endif

    {{-- Tabel Pembagian Batas per Kategori --}}
    @if ($isFeasible && count($allocations) > 0)
        <div class="glass-card overflow-hidden">
            <div class="px-6 py-4 border-b border-blue-100/70 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-slate-900 dark:text-white">Rekomendasi Batas per Kategori ({{ $nextMonth['label'] }})</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Rata-rata total pengeluaran saat ini: <span class="font-semibold text-slate-700 dark:text-slate-200">{{ \App\Support\Format::rupiah($totalCurrentAvg) }}</span>
                    </p>
                </div>

                @auth
                    <form method="POST" action="{{ route('analytics.optimization.apply') }}">
                        @csrf
                        <input type="hidden" name="target_tabungan" value="{{ $targetSavings }}">
                        <button type="submit" class="btn-secondary text-xs">
                            Simpan ke Anggaran {{ $nextMonth['short_label'] }}
                        </button>
                    </form>
                @endauth
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-blue-50/70 dark:bg-slate-800/80 border-b border-blue-100 dark:border-slate-700 text-xs uppercase tracking-wider text-slate-600 dark:text-slate-300">
                        <tr>
                            <th class="px-5 py-3.5 font-semibold">Kategori</th>
                            <th class="px-5 py-3.5 font-semibold">Sifat Biaya</th>
                            <th class="px-5 py-3.5 font-semibold text-right">Porsi Fleksibel</th>
                            <th class="px-5 py-3.5 font-semibold text-right">Rata-rata / Tetap</th>
                            <th class="px-5 py-3.5 font-semibold text-right">Saran Batas</th>
                            <th class="px-5 py-3.5 font-semibold text-right">Selisih</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach ($allocations as $row)
                            <tr class="hover:bg-blue-50/40 dark:hover:bg-slate-800/60 transition-colors {{ $row['is_fixed'] ? 'bg-indigo-50/30 dark:bg-indigo-950/20' : '' }}">
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-2">
                                        <span class="font-medium text-slate-800 dark:text-slate-200">{{ $row['name'] }}</span>
                                        @if ($row['is_leisure'])
                                            <span class="rounded-full bg-sky-50 dark:bg-sky-950/60 px-2 py-0.5 text-[10px] font-semibold text-sky-700 dark:text-sky-300 border border-sky-200/70 dark:border-sky-800/70">
                                                Prioritas Hemat
                                            </span>
                                        @endif
                                    </div>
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
                                <td class="px-5 py-3.5 text-right text-slate-700 dark:text-slate-300">{{ \App\Support\Format::rupiah($row['current_avg']) }}</td>
                                <td class="px-5 py-3.5 text-right font-bold text-slate-900 dark:text-white">{{ \App\Support\Format::rupiah($row['suggested_limit']) }}</td>
                                <td class="px-5 py-3.5 text-right font-semibold {{ $row['difference'] < 0 ? 'text-rose-600 dark:text-rose-400' : ($row['difference'] > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400 dark:text-slate-500') }}">
                                    {{ $row['is_fixed'] ? 'Tetap (Rp 0)' : \App\Support\Format::rupiah($row['difference'], true) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-blue-50/50 dark:bg-slate-800/80 border-t border-blue-100 dark:border-slate-700 font-bold text-slate-900 dark:text-white">
                        <tr>
                            <td class="px-5 py-3.5" colspan="2">Total Keseluruhan (Tetap + Fleksibel)</td>
                            <td class="px-5 py-3.5 text-right">100% Fleksibel</td>
                            <td class="px-5 py-3.5 text-right">{{ \App\Support\Format::rupiah($totalCurrentAvg) }}</td>
                            <td class="px-5 py-3.5 text-right text-blue-700 dark:text-blue-400">{{ \App\Support\Format::rupiah($spendingLimit) }}</td>
                            <td class="px-5 py-3.5 text-right {{ ($spendingLimit - $totalCurrentAvg) < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                                {{ \App\Support\Format::rupiah($spendingLimit - $totalCurrentAvg, true) }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    @endif

    {{-- Rekap Target Tabungan per Bulan --}}
    <div
        x-data="{
            editMonth: null,
            editAmount: 0,
            editNotes: '',
            startEdit(month, amount, notes) {
                this.editMonth = month;
                this.editAmount = amount;
                this.editNotes = notes || '';
            }
        }"
        class="glass-card overflow-hidden"
    >
        <div class="px-6 py-4 border-b border-blue-100/70 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h2 class="text-base font-semibold text-slate-900 dark:text-white">Target Tabungan per Bulan (Juli – Desember 2026)</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Perbandingan target tabungan tiap bulan terhadap realisasi tabungan (Pemasukan &minus; Pengeluaran).
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-3 text-xs">
                <span class="rounded-full bg-blue-50 dark:bg-blue-950/60 px-3 py-1 font-semibold text-blue-700 dark:text-blue-300 border border-blue-200/70 dark:border-blue-800/70">
                    Tercapai: {{ $monthlySavingsReport['summary']['achieved_count'] }} / {{ $monthlySavingsReport['summary']['total_months'] }} Bulan
                </span>
                <span class="rounded-full bg-slate-100 dark:bg-slate-800 px-3 py-1 font-semibold text-slate-700 dark:text-slate-200">
                    Total Realisasi: {{ \App\Support\Format::rupiah($monthlySavingsReport['summary']['total_actual']) }}
                </span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-blue-50/70 dark:bg-slate-800/80 border-b border-blue-100 dark:border-slate-700 text-xs uppercase tracking-wider text-slate-600 dark:text-slate-300">
                    <tr>
                        <th class="px-5 py-3.5 font-semibold">Bulan</th>
                        <th class="px-5 py-3.5 font-semibold text-right">Pemasukan</th>
                        <th class="px-5 py-3.5 font-semibold text-right">Pengeluaran</th>
                        <th class="px-5 py-3.5 font-semibold text-right">Realisasi Tabungan</th>
                        <th class="px-5 py-3.5 font-semibold text-right">Target Tabungan</th>
                        <th class="px-5 py-3.5 font-semibold text-right">Selisih</th>
                        <th class="px-5 py-3.5 font-semibold text-center">Status</th>
                        @auth
                            <th class="px-5 py-3.5 font-semibold text-right">Aksi</th>
                        @endauth
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach ($monthlySavingsReport['items'] as $item)
                        <tr class="hover:bg-blue-50/40 dark:hover:bg-slate-800/60 transition-colors">
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="font-semibold text-slate-800 dark:text-slate-200">{{ $item['label'] }}</span>
                                @if (! $item['is_complete'])
                                    <span class="ml-1 rounded-full bg-amber-100 dark:bg-amber-900/80 px-2 py-0.5 text-[10px] font-semibold text-amber-800 dark:text-amber-300">Berjalan</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right text-slate-600 dark:text-slate-400 whitespace-nowrap">{{ \App\Support\Format::rupiah($item['income']) }}</td>
                            <td class="px-5 py-3.5 text-right text-slate-600 dark:text-slate-400 whitespace-nowrap">{{ \App\Support\Format::rupiah($item['expense']) }}</td>
                            <td class="px-5 py-3.5 text-right font-semibold whitespace-nowrap {{ $item['actual_savings'] >= 0 ? 'text-slate-900 dark:text-white' : 'text-rose-600 dark:text-rose-400' }}">
                                {{ \App\Support\Format::rupiah($item['actual_savings']) }}
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                @auth
                                    <template x-if="editMonth !== '{{ $item['month'] }}'">
                                        <div>
                                            <span class="font-bold text-blue-700 dark:text-blue-400">{{ \App\Support\Format::rupiah($item['target_amount']) }}</span>
                                            @if ($item['notes'])
                                                <span class="block text-[11px] text-slate-400 dark:text-slate-500">{{ $item['notes'] }}</span>
                                            @endif
                                        </div>
                                    </template>
                                    <template x-if="editMonth === '{{ $item['month'] }}'">
                                        <form method="POST" action="{{ route('analytics.optimization.monthly-target') }}" class="flex flex-col sm:flex-row items-end justify-end gap-2">
                                            @csrf
                                            <input type="hidden" name="month" value="{{ $item['month'] }}">
                                            <input type="number" name="target_amount" min="0" step="50000" x-model="editAmount" required class="input-field py-1.5 w-32 text-right">
                                            <input type="text" name="notes" x-model="editNotes" placeholder="Catatan" class="input-field py-1.5 w-36">
                                            <button type="submit" class="btn-primary py-1.5 px-3 text-xs">Simpan</button>
                                            <button type="button" @click="editMonth = null" class="btn-secondary py-1.5 px-3 text-xs">Batal</button>
                                        </form>
                                    </template>
                                @else
                                    <div>
                                        <span class="font-bold text-blue-700 dark:text-blue-400">{{ \App\Support\Format::rupiah($item['target_amount']) }}</span>
                                        @if ($item['notes'])
                                            <span class="block text-[11px] text-slate-400 dark:text-slate-500">{{ $item['notes'] }}</span>
                                        @endif
                                    </div>
                                @endauth
                            </td>
                            <td class="px-5 py-3.5 text-right font-semibold whitespace-nowrap {{ $item['difference'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                {{ \App\Support\Format::rupiah($item['difference'], true) }}
                            </td>
                            <td class="px-5 py-3.5 text-center whitespace-nowrap">
                                @if ($item['achieved'])
                                    <span class="inline-flex items-center rounded-full bg-emerald-50 dark:bg-emerald-950/60 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/70">
                                        Tercapai ({{ number_format($item['percent'], 0) }}%)
                                    </span>
                                @elseif (! $item['is_complete'])
                                    <span class="inline-flex items-center rounded-full bg-amber-50 dark:bg-amber-950/60 px-2.5 py-0.5 text-xs font-semibold text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800/70">
                                        Berjalan
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-rose-50 dark:bg-rose-950/60 px-2.5 py-0.5 text-xs font-semibold text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800/70">
                                        Belum ({!! number_format($item['percent'], 0) !!}%)
                                    </span>
                                @endif
                            </td>
                            @auth
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <button
                                        type="button"
                                        x-show="editMonth !== '{{ $item['month'] }}'"
                                        @click='startEdit(@json($item['month']), {{ $item['target_amount'] }}, @json($item['notes']))'
                                        class="rounded-lg px-2.5 py-1 text-xs font-semibold text-blue-700 dark:text-blue-300 bg-blue-50 dark:bg-blue-950/60 hover:bg-blue-100 dark:hover:bg-blue-900/60 transition-colors cursor-pointer"
                                    >
                                        Ubah Target
                                    </button>
                                </td>
                            @endauth
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-blue-50/50 dark:bg-slate-800/80 border-t border-blue-100 dark:border-slate-700 font-bold text-slate-900 dark:text-white">
                    <tr>
                        <td class="px-5 py-3.5" colspan="3">Total 6 Bulan</td>
                        <td class="px-5 py-3.5 text-right">{{ \App\Support\Format::rupiah($monthlySavingsReport['summary']['total_actual']) }}</td>
                        <td class="px-5 py-3.5 text-right text-blue-700 dark:text-blue-400">{{ \App\Support\Format::rupiah($monthlySavingsReport['summary']['total_target']) }}</td>
                        <td class="px-5 py-3.5 text-right {{ ($monthlySavingsReport['summary']['total_actual'] - $monthlySavingsReport['summary']['total_target']) >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                            {{ \App\Support\Format::rupiah($monthlySavingsReport['summary']['total_actual'] - $monthlySavingsReport['summary']['total_target'], true) }}
                        </td>
                        <td colspan="{{ auth()->check() ? 2 : 1 }}"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
@endsection
