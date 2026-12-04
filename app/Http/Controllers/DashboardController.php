<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\PaymentMethod;
use App\Models\SavingsTarget;
use App\Models\Transaction;
use App\Support\Format;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $selectedMonth = $request->string('month', 'all')->toString() ?: 'all';
        $payload = $this->buildDashboardData($selectedMonth);

        return view('pages.dashboard', $payload);
    }

    public function data(Request $request): JsonResponse
    {
        $selectedMonth = $request->string('month', 'all')->toString() ?: 'all';

        return response()->json($this->buildDashboardData($selectedMonth));
    }

    private function buildDashboardData(string $selectedMonth): array
    {
        // Daftar bulan unik yang tersedia di database
        $availableMonths = Transaction::query()
            ->selectRaw("DATE_FORMAT(date, '%Y-%m') as month_key")
            ->groupBy('month_key')
            ->orderBy('month_key')
            ->pluck('month_key')
            ->map(fn (string $ym) => [
                'value' => $ym,
                'label' => Format::monthLabel($ym),
            ])
            ->values()
            ->all();

        $validMonthValues = array_column($availableMonths, 'value');
        if ($selectedMonth !== 'all' && ! in_array($selectedMonth, $validMonthValues, true)) {
            $selectedMonth = 'all';
        }

        // Query dasar terfilter bulan (jika bukan 'all')
        $filteredQuery = Transaction::query()
            ->when(
                $selectedMonth !== 'all',
                fn ($q) => $q->whereRaw("DATE_FORMAT(date, '%Y-%m') = ?", [$selectedMonth])
            );

        $totalIncome = (int) (clone $filteredQuery)->where('type', 'income')->sum('amount');
        $totalExpense = (int) (clone $filteredQuery)->where('type', 'expense')->sum('amount');
        $balance = $totalIncome - $totalExpense;

        // Tren pemasukan vs pengeluaran per bulan (Juli–Desember / semua bulan tersedia)
        $monthlySeries = Transaction::query()
            ->selectRaw("DATE_FORMAT(date, '%Y-%m') as month_key")
            ->selectRaw("SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) as total_income")
            ->selectRaw("SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) as total_expense")
            ->groupBy('month_key')
            ->orderBy('month_key')
            ->get()
            ->map(fn ($row) => [
                'month' => $row->month_key,
                'label' => Format::shortMonthLabel($row->month_key),
                'income' => (int) $row->total_income,
                'expense' => (int) $row->total_expense,
            ])
            ->values()
            ->all();

        // Pengeluaran per kategori untuk grafik donat
        $expenseByCategory = Category::query()
            ->select('categories.id', 'categories.name')
            ->selectRaw('COALESCE(SUM(transactions.amount), 0) as total')
            ->join('transactions', 'transactions.category_id', '=', 'categories.id')
            ->where('transactions.type', 'expense')
            ->when(
                $selectedMonth !== 'all',
                fn ($q) => $q->whereRaw("DATE_FORMAT(transactions.date, '%Y-%m') = ?", [$selectedMonth])
            )
            ->groupBy('categories.id', 'categories.name')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => [
                'name' => $row->name,
                'total' => (int) $row->total,
                'formatted' => Format::rupiah((int) $row->total),
            ])
            ->values()
            ->all();

        // Ringkasan per metode pembayaran
        $paymentSummaries = PaymentMethod::query()
            ->select('payment_methods.id', 'payment_methods.name')
            ->selectRaw("COALESCE(SUM(CASE WHEN transactions.type = 'income' THEN transactions.amount ELSE 0 END), 0) as total_income")
            ->selectRaw("COALESCE(SUM(CASE WHEN transactions.type = 'expense' THEN transactions.amount ELSE 0 END), 0) as total_expense")
            ->leftJoin('transactions', function ($join) use ($selectedMonth) {
                $join->on('transactions.payment_method_id', '=', 'payment_methods.id');
                if ($selectedMonth !== 'all') {
                    $join->whereRaw("DATE_FORMAT(transactions.date, '%Y-%m') = ?", [$selectedMonth]);
                }
            })
            ->groupBy('payment_methods.id', 'payment_methods.name')
            ->orderBy('payment_methods.id')
            ->get()
            ->map(function ($row) {
                $income = (int) $row->total_income;
                $expense = (int) $row->total_expense;
                $net = $income - $expense;

                return [
                    'name' => $row->name,
                    'income' => $income,
                    'expense' => $expense,
                    'net' => $net,
                    'income_formatted' => Format::rupiah($income),
                    'expense_formatted' => Format::rupiah($expense),
                    'net_formatted' => Format::rupiah($net),
                ];
            })
            ->values()
            ->all();

        // 5 transaksi terakhir
        $latestTransactions = Transaction::with(['category', 'paymentMethod'])
            ->when(
                $selectedMonth !== 'all',
                fn ($q) => $q->whereRaw("DATE_FORMAT(date, '%Y-%m') = ?", [$selectedMonth])
            )
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(fn (Transaction $trx) => [
                'id' => $trx->id,
                'date_formatted' => $trx->date->translatedFormat('d M Y'),
                'type' => $trx->type,
                'category' => $trx->category->name,
                'payment_method' => $trx->paymentMethod->name,
                'description' => $trx->description ?: '-',
                'amount' => $trx->amount,
                'amount_formatted' => Format::rupiah($trx->amount),
            ])
            ->values()
            ->all();

        $targetAmount = $selectedMonth === 'all'
            ? (int) SavingsTarget::sum('target_amount')
            : (int) (SavingsTarget::where('month', $selectedMonth)->value('target_amount') ?? 0);

        $savingsGap = $balance - $targetAmount;
        $savingsPercent = $targetAmount > 0 ? round(max(0, ($balance / $targetAmount) * 100), 1) : 0.0;
        $savingsAchieved = $targetAmount > 0 && $balance >= $targetAmount;

        return [
            'selectedMonth' => $selectedMonth,
            'selectedMonthLabel' => $selectedMonth === 'all' ? 'Semua Bulan (Jul – Des 2026)' : Format::monthLabel($selectedMonth),
            'availableMonths' => $availableMonths,
            'summary' => [
                'income' => $totalIncome,
                'expense' => $totalExpense,
                'balance' => $balance,
                'income_formatted' => Format::rupiah($totalIncome),
                'expense_formatted' => Format::rupiah($totalExpense),
                'balance_formatted' => Format::rupiah($balance),
            ],
            'savingsProgress' => [
                'target' => $targetAmount,
                'actual' => $balance,
                'gap' => $savingsGap,
                'percent' => $savingsPercent,
                'achieved' => $savingsAchieved,
                'has_target' => $targetAmount > 0,
                'target_formatted' => Format::rupiah($targetAmount),
                'actual_formatted' => Format::rupiah($balance),
                'gap_formatted' => Format::rupiah($savingsGap, true),
            ],
            'monthlySeries' => $monthlySeries,
            'expenseByCategory' => $expenseByCategory,
            'paymentSummaries' => $paymentSummaries,
            'latestTransactions' => $latestTransactions,
        ];
    }
}
