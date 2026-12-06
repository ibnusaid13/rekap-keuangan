@extends('layouts.app')

@section('title', 'Transaksi')

@section('content')
<div
    x-data="{
        showCreate: false,
        showEdit: false,
        showSyncGuide: false,
        editForm: {
            id: null,
            date: '',
            type: 'expense',
            category_id: '',
            payment_method_id: '',
            description: '',
            amount: '',
        },
        openEdit(trx) {
            this.editForm = { ...trx };
            this.showEdit = true;
        }
    }"
    class="space-y-6"
>
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Data Transaksi</h1>
            <div class="mt-1 flex flex-wrap items-center gap-2 text-sm text-slate-500 dark:text-slate-400">
                <span>Kelola seluruh catatan pemasukan dan pengeluaran bulanan.</span>
                @auth
                    @if (filled(config('services.google_sheets.webhook_url')))
                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 dark:bg-emerald-950/60 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/70">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                            Auto-Sync Google Sheets Aktif
                        </span>
                    @else
                        <button
                            type="button"
                            @click="showSyncGuide = true"
                            class="inline-flex items-center gap-1 rounded-full bg-blue-50 dark:bg-blue-950/60 px-2.5 py-0.5 text-xs font-semibold text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800/70 hover:bg-blue-100 dark:hover:bg-blue-900/60 cursor-pointer"
                        >
                            Hubungkan Auto-Sync Google Sheets
                        </button>
                    @endif
                @endauth
            </div>
        </div>
        @auth
            <button type="button" @click="showCreate = true" class="btn-primary">
                + Tambah Transaksi
            </button>
        @else
            <a href="{{ route('login') }}" class="btn-secondary text-xs">
                Login untuk Kelola Data
            </a>
        @endauth
    </div>

    {{-- Validasi Error --}}
    @if ($errors->any())
        <div class="rounded-2xl border border-rose-200 dark:border-rose-800/70 bg-rose-50/90 dark:bg-rose-950/60 p-4 text-sm text-rose-800 dark:text-rose-200">
            <p class="font-semibold mb-1">Periksa kembali input Anda:</p>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Pencarian & Filter --}}
    <form method="GET" action="{{ route('transactions.index') }}" class="glass-card p-5">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <input
                type="text"
                name="search"
                value="{{ $search }}"
                placeholder="Cari keterangan, kategori..."
                class="input-field lg:col-span-2"
            >

            <select name="month" class="input-field">
                <option value="">Semua Bulan</option>
                @foreach ($months as $m)
                    <option value="{{ $m['value'] }}" @selected($month === $m['value'])>{{ $m['label'] }}</option>
                @endforeach
            </select>

            <select name="category_id" class="input-field">
                <option value="">Semua Kategori</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->id }}" @selected((string) $categoryId === (string) $cat->id)>{{ $cat->name }}</option>
                @endforeach
            </select>

            <select name="type" class="input-field">
                <option value="">Semua Tipe</option>
                <option value="income" @selected($type === 'income')>Pemasukan</option>
                <option value="expense" @selected($type === 'expense')>Pengeluaran</option>
            </select>
        </div>

        <div class="mt-3 flex flex-wrap items-center justify-end gap-2">
            <a href="{{ route('transactions.index') }}" class="btn-secondary">Reset</a>
            <button type="submit" class="btn-primary">Terapkan Filter</button>
        </div>
    </form>

    {{-- Tabel Transaksi --}}
    <div class="glass-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-blue-50/70 dark:bg-slate-800/80 border-b border-blue-100 dark:border-slate-700 text-xs uppercase tracking-wider text-slate-600 dark:text-slate-300">
                    <tr>
                        <th class="px-5 py-3.5 font-semibold">Tanggal</th>
                        <th class="px-5 py-3.5 font-semibold">Tipe</th>
                        <th class="px-5 py-3.5 font-semibold">Kategori</th>
                        <th class="px-5 py-3.5 font-semibold">Metode</th>
                        <th class="px-5 py-3.5 font-semibold">Keterangan</th>
                        <th class="px-5 py-3.5 font-semibold text-right">Nominal</th>
                        @auth
                            <th class="px-5 py-3.5 font-semibold text-right">Aksi</th>
                        @endauth
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse ($transactions as $trx)
                        @php
                            $trxPayload = [
                                'id' => $trx->id,
                                'date' => $trx->date->format('Y-m-d'),
                                'type' => $trx->type,
                                'category_id' => $trx->category_id,
                                'payment_method_id' => $trx->payment_method_id,
                                'description' => $trx->description ?? '',
                                'amount' => $trx->amount,
                            ];
                        @endphp
                        <tr class="hover:bg-blue-50/40 dark:hover:bg-slate-800/60 transition-colors">
                            <td class="px-5 py-3.5 whitespace-nowrap text-slate-600 dark:text-slate-400">
                                {{ $trx->date->translatedFormat('d M Y') }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                @if ($trx->type === 'income')
                                    <span class="inline-flex items-center rounded-full bg-emerald-50 dark:bg-emerald-950/60 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:text-emerald-300 border border-emerald-200/70 dark:border-emerald-800/70">
                                        Pemasukan
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-rose-50 dark:bg-rose-950/60 px-2.5 py-0.5 text-xs font-semibold text-rose-700 dark:text-rose-300 border border-rose-200/70 dark:border-rose-800/70">
                                        Pengeluaran
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-medium text-slate-800 dark:text-slate-200">
                                {{ $trx->category->name }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-slate-600 dark:text-slate-400">
                                {{ $trx->paymentMethod->name }}
                            </td>
                            <td class="px-5 py-3.5 text-slate-600 dark:text-slate-300 max-w-xs truncate">
                                {{ $trx->description ?: '-' }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right font-semibold {{ $trx->type === 'income' ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                {{ \App\Support\Format::rupiah($trx->amount) }}
                            </td>
                            @auth
                                <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <button
                                            type="button"
                                            @click='openEdit(@json($trxPayload))'
                                            class="rounded-lg px-2.5 py-1 text-xs font-semibold text-blue-700 dark:text-blue-300 bg-blue-50 dark:bg-blue-950/60 hover:bg-blue-100 dark:hover:bg-blue-900/60 transition-colors cursor-pointer"
                                        >
                                            Ubah
                                        </button>
                                        <form
                                            method="POST"
                                            action="{{ route('transactions.destroy', $trx) }}"
                                            onsubmit="return confirm('Yakin ingin menghapus transaksi ini?')"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                class="rounded-lg px-2.5 py-1 text-xs font-semibold text-rose-700 dark:text-rose-300 bg-rose-50 dark:bg-rose-950/60 hover:bg-rose-100 dark:hover:bg-rose-900/60 transition-colors cursor-pointer"
                                            >
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            @endauth
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ auth()->check() ? 7 : 6 }}" class="px-5 py-10 text-center text-slate-400 dark:text-slate-500">
                                Tidak ada data transaksi yang sesuai dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($transactions->hasPages())
            <div class="border-t border-blue-100/70 dark:border-slate-800 px-5 py-4 bg-white/60 dark:bg-slate-900/60">
                {{ $transactions->links() }}
            </div>
        @endif
    </div>

    @auth
    {{-- Modal Tambah Transaksi --}}
    <div x-cloak x-show="showCreate" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 dark:bg-slate-950/70 backdrop-blur-xs p-4">
        <div @click.outside="showCreate = false" class="glass-card bg-white dark:bg-slate-900 w-full max-w-lg p-6 shadow-xl">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-bold text-slate-900 dark:text-white">Tambah Transaksi</h2>
                <button type="button" @click="showCreate = false" class="text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 text-xl cursor-pointer">&times;</button>
            </div>

            <form method="POST" action="{{ route('transactions.store') }}" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Tanggal</label>
                        <input type="date" name="date" value="{{ old('date', now()->format('Y-m-d')) }}" required class="input-field">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Tipe Transaksi</label>
                        <select name="type" required class="input-field">
                            <option value="expense" @selected(old('type') === 'expense')>Pengeluaran</option>
                            <option value="income" @selected(old('type') === 'income')>Pemasukan</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Kategori</label>
                        <select name="category_id" required class="input-field">
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Metode Pembayaran</label>
                        <select name="payment_method_id" required class="input-field">
                            @foreach ($paymentMethods as $pm)
                                <option value="{{ $pm->id }}">{{ $pm->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Nominal (Rp)</label>
                    <input type="number" name="amount" min="1" step="1" placeholder="Contoh: 25000" required class="input-field">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Keterangan</label>
                    <input type="text" name="description" maxlength="500" placeholder="Contoh: Makan siang" class="input-field">
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showCreate = false" class="btn-secondary">Batal</button>
                    <button type="submit" class="btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Ubah Transaksi --}}
    <div x-cloak x-show="showEdit" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 dark:bg-slate-950/70 backdrop-blur-xs p-4">
        <div @click.outside="showEdit = false" class="glass-card bg-white dark:bg-slate-900 w-full max-w-lg p-6 shadow-xl">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-bold text-slate-900 dark:text-white">Ubah Transaksi</h2>
                <button type="button" @click="showEdit = false" class="text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 text-xl cursor-pointer">&times;</button>
            </div>

            <form method="POST" :action="`{{ url('/transaksi') }}/${editForm.id}`" class="space-y-4">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Tanggal</label>
                        <input type="date" name="date" x-model="editForm.date" required class="input-field">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Tipe Transaksi</label>
                        <select name="type" x-model="editForm.type" required class="input-field">
                            <option value="expense">Pengeluaran</option>
                            <option value="income">Pemasukan</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Kategori</label>
                        <select name="category_id" x-model="editForm.category_id" required class="input-field">
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Metode Pembayaran</label>
                        <select name="payment_method_id" x-model="editForm.payment_method_id" required class="input-field">
                            @foreach ($paymentMethods as $pm)
                                <option value="{{ $pm->id }}">{{ $pm->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Nominal (Rp)</label>
                    <input type="number" name="amount" min="1" step="1" x-model="editForm.amount" required class="input-field">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Keterangan</label>
                    <input type="text" name="description" maxlength="500" x-model="editForm.description" class="input-field">
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showEdit = false" class="btn-secondary">Batal</button>
                    <button type="submit" class="btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Panduan Auto-Sync Google Sheets --}}
    <div x-cloak x-show="showSyncGuide" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 dark:bg-slate-950/70 backdrop-blur-xs p-4">
        <div @click.outside="showSyncGuide = false" class="glass-card bg-white dark:bg-slate-900 w-full max-w-xl p-6 shadow-xl space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-bold text-slate-900 dark:text-white">Hubungkan Auto-Sync Google Sheets</h2>
                <button type="button" @click="showSyncGuide = false" class="text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 text-xl cursor-pointer">&times;</button>
            </div>
            <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                Agar setiap transaksi baru otomatis masuk ke <strong>Sheet1</strong> Google Sheets Anda:
            </p>
            <ol class="list-decimal list-inside text-xs text-slate-600 dark:text-slate-300 space-y-1.5">
                <li>Di Google Sheets, buka <strong>Extensions &rarr; Apps Script</strong> dan tempel kode berikut:</li>
            </ol>
            <pre class="rounded-xl bg-slate-950 border border-slate-800 text-slate-100 p-3 text-[11px] overflow-x-auto"><code>function doPost(e) {
  const data = JSON.parse(e.postData.contents);
  const sheet = SpreadsheetApp.getActiveSpreadsheet().getSheetByName("Sheet1");
  sheet.appendRow([data.date, data.type, data.category, data.payment_method, data.description, data.amount]);
  return ContentService.createTextOutput(JSON.stringify({ ok: true })).setMimeType(ContentService.MimeType.JSON);
}</code></pre>
            <ol start="2" class="list-decimal list-inside text-xs text-slate-600 dark:text-slate-300 space-y-1.5">
                <li>Klik <strong>Deploy &rarr; New deployment &rarr; Web app</strong> (Execute as: <em>Me</em>, Who has access: <em>Anyone</em>).</li>
                <li>Salin URL Web App tersebut ke variabel <code>GOOGLE_SHEETS_WEBHOOK_URL</code> di <code>.env</code> atau Docker.</li>
            </ol>
            <div class="flex justify-end">
                <button type="button" @click="showSyncGuide = false" class="btn-primary">Tutup</button>
            </div>
        </div>
    </div>
    @endauth
</div>
@endsection
