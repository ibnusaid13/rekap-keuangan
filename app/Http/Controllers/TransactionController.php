<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\PaymentMethod;
use App\Models\Transaction;
use App\Services\GoogleSheetSyncService;
use App\Support\Format;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('search')->toString());
        $month = $request->string('month')->toString();
        $categoryId = $request->string('category_id')->toString();
        $type = $request->string('type')->toString();

        $transactions = Transaction::with(['category', 'paymentMethod'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('description', 'like', "%{$search}%")
                        ->orWhereHas('category', fn ($q) => $q->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('paymentMethod', fn ($q) => $q->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($month !== '', fn ($query) => $query->whereRaw("DATE_FORMAT(date, '%Y-%m') = ?", [$month]))
            ->when($categoryId !== '', fn ($query) => $query->where('category_id', $categoryId))
            ->when(in_array($type, ['income', 'expense'], true), fn ($query) => $query->where('type', $type))
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $months = Transaction::query()
            ->selectRaw("DATE_FORMAT(date, '%Y-%m') as month_key")
            ->groupBy('month_key')
            ->orderBy('month_key')
            ->pluck('month_key')
            ->map(fn (string $ym) => [
                'value' => $ym,
                'label' => Format::monthLabel($ym),
            ]);

        $categories = Category::orderBy('name')->get();
        $paymentMethods = PaymentMethod::orderBy('id')->get();

        return view('pages.transactions', compact(
            'transactions',
            'months',
            'categories',
            'paymentMethods',
            'search',
            'month',
            'categoryId',
            'type'
        ));
    }

    public function store(Request $request, GoogleSheetSyncService $sheetSync): RedirectResponse
    {
        $transaction = Transaction::create($this->validateTransaction($request));

        $message = 'Transaksi berhasil ditambahkan.';
        if ($sheetSync->isEnabled()) {
            $synced = $sheetSync->appendTransaction($transaction);
            $message = $synced
                ? 'Transaksi berhasil ditambahkan dan otomatis tersimpan ke Google Sheets.'
                : 'Transaksi berhasil ditambahkan ke database, namun sinkronisasi ke Google Sheets gagal.';
        }

        return redirect()
            ->route('transactions.index')
            ->with('success', $message);
    }

    public function update(Request $request, Transaction $transaction): RedirectResponse
    {
        $transaction->update($this->validateTransaction($request));

        return redirect()
            ->route('transactions.index')
            ->with('success', 'Transaksi berhasil diperbarui.');
    }

    private function validateTransaction(Request $request): array
    {
        return $request->validate([
            'date' => ['required', 'date'],
            'type' => ['required', 'in:income,expense'],
            'category_id' => ['required', 'exists:categories,id'],
            'payment_method_id' => ['required', 'exists:payment_methods,id'],
            'description' => ['nullable', 'string', 'max:500'],
            'amount' => ['required', 'integer', 'min:1'],
        ], [
            'date.required' => 'Tanggal wajib diisi.',
            'type.required' => 'Tipe transaksi wajib dipilih.',
            'category_id.required' => 'Kategori wajib dipilih.',
            'payment_method_id.required' => 'Metode pembayaran wajib dipilih.',
            'amount.required' => 'Nominal wajib diisi.',
            'amount.min' => 'Nominal minimal Rp 1.',
        ]);
    }

    public function destroy(Transaction $transaction): RedirectResponse
    {
        $transaction->delete();

        return redirect()
            ->route('transactions.index')
            ->with('success', 'Transaksi berhasil dihapus.');
    }
}
