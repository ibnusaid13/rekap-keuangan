@extends('layouts.app')

@section('title', 'Optimasi Anggaran')

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Optimasi Target Tabungan</h1>
        <p class="mt-1 text-sm text-slate-500">
            Tentukan target tabungan untuk <span class="font-semibold text-blue-700">{{ $nextMonth['label'] }}</span>.
            Sistem menghitung batas pengeluaran dan memprioritaskan penghematan pada <span class="font-semibold text-slate-700">Jajan / Hiburan</span> lebih dulu.
        </p>
    </div>

    {{-- Form Target Tabungan --}}
    <form method="GET" action="{{ route('analytics.optimization') }}" class="glass-card p-6">
        <div class="flex flex-col md:flex-row md:items-end gap-4">
            <div class="flex-1">
                <label for="target_tabungan" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">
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
                        class="btn-secondary py-2 px-3 text-xs {{ $targetSavings === $preset ? 'bg-blue-50 border-blue-400 text-blue-700 font-semibold' : '' }}"
                    >
                        {{ \App\Support\Format::rupiah($preset) }}
                    </a>
                @endforeach
                <button type="submit" class="btn-primary">Hitung Optimasi</button>
            </div>
        </div>
    </form>

    {{-- 3 Kartu Ringkasan Rumus --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <div class="glass-card card-hover p-6">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Prediksi Pemasukan (MA 3 Bln)</span>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ \App\Support\Format::rupiah($predictedIncome) }}</p>
            <p class="mt-1 text-xs text-slate-500">Rata-rata pemasukan 3 bulan lengkap terakhir</p>
        </div>

        <div class="glass-card card-hover p-6">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Target Tabungan</span>
            <p class="mt-2 text-2xl font-bold text-blue-700">{{ \App\Support\Format::rupiah($targetSavings) }}</p>
            <p class="mt-1 text-xs text-slate-500">Dana yang ingin disisihkan bulan depan</p>
        </div>

        <div class="glass-card card-hover p-6 {{ $isFeasible ? 'bg-gradient-to-br from-blue-600 to-blue-700 text-white border-blue-200' : 'bg-rose-50 border-rose-200 text-rose-900' }}">
            <span class="text-xs font-semibold uppercase tracking-wider {{ $isFeasible ? 'text-blue-100' : 'text-rose-600' }}">
                Batas Pengeluaran Maksimal
            </span>
            <p class="mt-2 text-2xl font-bold {{ $isFeasible ? 'text-white' : 'text-rose-700' }}">
                {{ \App\Support\Format::rupiah($spendingLimit) }}
            </p>
            <p class="mt-1 text-xs {{ $isFeasible ? 'text-blue-100' : 'text-rose-600' }}">
                Rumus: Prediksi Pemasukan &minus; Target Tabungan
            </p>
        </div>
    </div>

    {{-- Pesan Status Kelayakan Target --}}
    @if (! $isFeasible)
        <div class="rounded-2xl border border-rose-200 bg-rose-50/90 p-5 text-rose-900">
            <h2 class="text-base font-bold text-rose-800">Target Tabungan Tidak Mungkin Tercapai</h2>
            <p class="mt-1 text-sm text-rose-700">{{ $message }}</p>
        </div>
    @elseif ($needsEssentialCut)
        <div class="rounded-2xl border border-amber-200 bg-amber-50/90 p-5 text-amber-900">
            <h2 class="text-sm font-bold text-amber-800">Perlu Penghematan Ketat</h2>
            <p class="mt-1 text-sm text-amber-800">{{ $message }}</p>
        </div>
    @else
        <div class="rounded-2xl border border-blue-200 bg-blue-50/80 p-5 text-blue-900">
            <h2 class="text-sm font-bold text-blue-800">Simulasi Tersedia</h2>
            <p class="mt-1 text-sm text-blue-800">{{ $message }}</p>
        </div>
    @endif

    {{-- Tabel Pembagian Batas per Kategori --}}
    @if ($isFeasible && count($allocations) > 0)
        <div class="glass-card overflow-hidden">
            <div class="px-6 py-4 border-b border-blue-100/70 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Rekomendasi Batas per Kategori ({{ $nextMonth['label'] }})</h2>
                    <p class="text-xs text-slate-500">
                        Rata-rata total pengeluaran saat ini: <span class="font-semibold text-slate-700">{{ \App\Support\Format::rupiah($totalCurrentAvg) }}</span>
                    </p>
                </div>

                <form method="POST" action="{{ route('analytics.optimization.apply') }}">
                    @csrf
                    <input type="hidden" name="target_tabungan" value="{{ $targetSavings }}">
                    <button type="submit" class="btn-secondary text-xs">
                        Simpan ke Anggaran {{ $nextMonth['short_label'] }}
                    </button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-blue-50/70 border-b border-blue-100 text-xs uppercase tracking-wider text-slate-600">
                        <tr>
                            <th class="px-5 py-3.5 font-semibold">Kategori</th>
                            <th class="px-5 py-3.5 font-semibold text-right">Porsi</th>
                            <th class="px-5 py-3.5 font-semibold text-right">Rata-rata Sekarang</th>
                            <th class="px-5 py-3.5 font-semibold text-right">Saran Batas</th>
                            <th class="px-5 py-3.5 font-semibold text-right">Selisih</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($allocations as $row)
                            <tr class="hover:bg-blue-50/40 transition-colors">
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-2">
                                        <span class="font-medium text-slate-800">{{ $row['name'] }}</span>
                                        @if ($row['is_leisure'])
                                            <span class="rounded-full bg-sky-50 px-2 py-0.5 text-[10px] font-semibold text-sky-700 border border-sky-200/70">
                                                Prioritas Hemat
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 text-right text-slate-500">{{ number_format($row['share_percent'], 1, ',', '.') }}%</td>
                                <td class="px-5 py-3.5 text-right text-slate-700">{{ \App\Support\Format::rupiah($row['current_avg']) }}</td>
                                <td class="px-5 py-3.5 text-right font-bold text-slate-900">{{ \App\Support\Format::rupiah($row['suggested_limit']) }}</td>
                                <td class="px-5 py-3.5 text-right font-semibold {{ $row['difference'] < 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                                    {{ \App\Support\Format::rupiah($row['difference'], true) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-blue-50/50 border-t border-blue-100 font-bold text-slate-900">
                        <tr>
                            <td class="px-5 py-3.5">Total</td>
                            <td class="px-5 py-3.5 text-right">100%</td>
                            <td class="px-5 py-3.5 text-right">{{ \App\Support\Format::rupiah($totalCurrentAvg) }}</td>
                            <td class="px-5 py-3.5 text-right text-blue-700">{{ \App\Support\Format::rupiah($spendingLimit) }}</td>
                            <td class="px-5 py-3.5 text-right {{ ($spendingLimit - $totalCurrentAvg) < 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                                {{ \App\Support\Format::rupiah($spendingLimit - $totalCurrentAvg, true) }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
