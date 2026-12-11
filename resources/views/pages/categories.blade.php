@extends('layouts.app')

@section('title', 'Kategori')

@section('content')
<div
    x-data="{
        createFixed: false,
        editId: null,
        editName: '',
        editFixed: false,
        editFixedAmount: '',
        startEdit(id, name, isFixed, fixedAmount) {
            this.editId = id;
            this.editName = name;
            this.editFixed = Boolean(isFixed);
            this.editFixedAmount = fixedAmount ? String(fixedAmount) : '';
        }
    }"
    class="space-y-6"
>
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Data Kategori</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                Pisahkan kategori <span class="font-semibold text-indigo-700 dark:text-indigo-300">Biaya Tetap (Fixed Cost)</span>
                seperti cicilan/tagihan wajib dari <span class="font-semibold text-slate-700 dark:text-slate-200">Biaya Fleksibel (Variable Cost)</span>
                agar biaya tetap tidak ikut dipotong pada Optimasi &amp; Adaptability.
            </p>
        </div>
        @guest
            <a href="{{ route('login') }}" class="btn-secondary text-xs shrink-0">
                Login untuk Kelola Kategori
            </a>
        @endguest
    </div>

    @if ($errors->any())
        <div class="rounded-2xl border border-rose-200 bg-rose-50/90 p-4 text-sm text-rose-800 dark:border-rose-800/70 dark:bg-rose-950/60 dark:text-rose-200">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <div class="grid grid-cols-1 {{ auth()->check() ? 'lg:grid-cols-3' : '' }} gap-6 items-start">
        {{-- Form Tambah Kategori (Khusus Pemilik) --}}
        @auth
            <div class="glass-card card-hover p-6">
                <h2 class="text-base font-semibold text-slate-900 dark:text-white mb-4">Tambah Kategori Baru</h2>
                <form method="POST" action="{{ route('categories.store') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="category-name" class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Nama Kategori</label>
                        <input
                            id="category-name"
                            type="text"
                            name="name"
                            value="{{ old('name') }}"
                            placeholder="Contoh: Cicilan Paylater"
                            required
                            class="input-field"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1.5">Sifat Pengeluaran</label>
                        <select
                            name="is_fixed"
                            x-model="createFixed"
                            @change="createFixed = ($event.target.value === '1')"
                            class="input-field"
                        >
                            <option value="0">Biaya Fleksibel (Variable Cost)</option>
                            <option value="1">Biaya Tetap (Fixed Cost — Terkunci)</option>
                        </select>
                    </div>

                    <div x-show="createFixed" x-cloak>
                        <label for="fixed-amount" class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">
                            Nominal Tetap / Bulan (Rp) <span class="font-normal text-slate-400">(opsional)</span>
                        </label>
                        <input
                            id="fixed-amount"
                            type="number"
                            name="fixed_amount"
                            min="0"
                            step="10000"
                            value="{{ old('fixed_amount') }}"
                            placeholder="Contoh: 500000"
                            class="input-field"
                        >
                        <p class="mt-1 text-[11px] text-slate-400 dark:text-slate-500">
                            Jika dikosongkan, sistem otomatis memakai rata-rata transaksi bulanan kategori ini.
                        </p>
                    </div>

                    <button type="submit" class="btn-primary w-full">+ Tambah Kategori</button>
                </form>
            </div>
        @endauth

        {{-- Daftar Kategori --}}
        <div class="glass-card overflow-hidden {{ auth()->check() ? 'lg:col-span-2' : '' }}">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-blue-50/70 border-b border-blue-100 text-xs uppercase tracking-wider text-slate-600 dark:bg-slate-800/80 dark:border-slate-700 dark:text-slate-300">
                        <tr>
                            <th class="px-5 py-3.5 font-semibold">Nama Kategori</th>
                            <th class="px-5 py-3.5 font-semibold">Sifat Biaya</th>
                            <th class="px-5 py-3.5 font-semibold text-center">Transaksi</th>
                            @auth
                                <th class="px-5 py-3.5 font-semibold text-right">Aksi</th>
                            @endauth
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach ($categories as $category)
                            <tr class="hover:bg-blue-50/40 dark:hover:bg-slate-800/60 transition-colors">
                                <td class="px-5 py-3.5">
                                    @auth
                                        <template x-if="editId !== {{ $category->id }}">
                                            <span class="font-medium text-slate-800 dark:text-slate-100">{{ $category->name }}</span>
                                        </template>

                                        <template x-if="editId === {{ $category->id }}">
                                            <form method="POST" action="{{ route('categories.update', $category) }}" class="space-y-2">
                                                @csrf
                                                @method('PUT')
                                                <input type="text" name="name" x-model="editName" required class="input-field py-1.5">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <select
                                                        name="is_fixed"
                                                        :value="editFixed ? '1' : '0'"
                                                        @change="editFixed = ($event.target.value === '1')"
                                                        class="input-field py-1.5 text-xs w-44"
                                                    >
                                                        <option value="0">Biaya Fleksibel</option>
                                                        <option value="1">Biaya Tetap (Terkunci)</option>
                                                    </select>
                                                    <input
                                                        x-show="editFixed"
                                                        type="number"
                                                        name="fixed_amount"
                                                        min="0"
                                                        step="10000"
                                                        x-model="editFixedAmount"
                                                        placeholder="Nominal tetap (opsional)"
                                                        class="input-field py-1.5 text-xs w-40"
                                                    >
                                                    <button type="submit" class="btn-primary py-1.5 px-3 text-xs">Simpan</button>
                                                    <button type="button" @click="editId = null" class="btn-secondary py-1.5 px-3 text-xs">Batal</button>
                                                </div>
                                            </form>
                                        </template>
                                    @else
                                        <span class="font-medium text-slate-800 dark:text-slate-100">{{ $category->name }}</span>
                                    @endauth
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    @if ($category->is_fixed)
                                        <span class="inline-flex items-center gap-1 rounded-full border border-indigo-200 bg-indigo-50 px-2.5 py-0.5 text-xs font-semibold text-indigo-700 dark:border-indigo-800/70 dark:bg-indigo-950/60 dark:text-indigo-300">
                                            Biaya Tetap
                                        </span>
                                        @if ($category->fixed_amount)
                                            <span class="block mt-0.5 text-[11px] font-medium text-slate-500 dark:text-slate-400">
                                                {{ \App\Support\Format::rupiah($category->fixed_amount) }}/bln
                                            </span>
                                        @endif
                                    @else
                                        <span class="inline-flex items-center rounded-full border border-slate-200 bg-slate-50 px-2.5 py-0.5 text-xs font-medium text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                            Biaya Fleksibel
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-center">
                                    <span class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-semibold text-blue-700 dark:bg-blue-950/70 dark:text-blue-300">
                                        {{ $category->transactions_count }}
                                    </span>
                                </td>
                                @auth
                                    <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                        <button
                                            type="button"
                                            x-show="editId !== {{ $category->id }}"
                                            @click='startEdit({{ $category->id }}, @json($category->name), {{ $category->is_fixed ? 'true' : 'false' }}, {{ $category->fixed_amount ?? 'null' }})'
                                            class="rounded-lg px-3 py-1 text-xs font-semibold text-blue-700 bg-blue-50 hover:bg-blue-100 dark:bg-blue-950/70 dark:text-blue-300 dark:hover:bg-blue-900/70 transition-colors cursor-pointer"
                                        >
                                            Ubah
                                        </button>
                                    </td>
                                @endauth
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
