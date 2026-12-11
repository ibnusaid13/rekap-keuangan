<?php

namespace App\Services;

use App\Models\Budget;
use App\Models\Category;
use App\Models\Transaction;
use App\Support\Format;
use Carbon\Carbon;

class AdaptiveBudgetService
{
    public function __construct(
        private readonly PredictionService $predictionService,
        private readonly OptimizationService $optimizationService
    ) {}

    /**
     * Fitur Adaptability (Re-budgeting Otomatis):
     * 1. Ambil batas pengeluaran maksimum awal (default dari Optimasi atau input pengguna).
     * 2. Kurangi dengan pengeluaran tak terduga (dana darurat/tambahan) -> sisa anggaran baru.
     * 3. Kunci/sisihkan seluruh Biaya Tetap (Fixed Cost) agar nilainya 100% utuh.
     * 4. Bagi sisa anggaran ke kategori Pengeluaran Fleksibel (Variable Cost)
     *    sesuai proporsi persentase kebiasaan harian.
     */
    public function rebudget(
        ?int $requestedInitialLimit = null,
        int $unexpectedExpense = 0,
        ?string $unexpectedNote = null
    ): array {
        $optimization = $this->optimizationService->simulate();
        $defaultInitialLimit = max(0, (int) $optimization['spendingLimit']);
        $initialSpendingLimit = $requestedInitialLimit !== null
            ? max(0, $requestedInitialLimit)
            : $defaultInitialLimit;

        $unexpectedExpense = max(0, $unexpectedExpense);
        $unexpectedNote = filled($unexpectedNote) ? trim($unexpectedNote) : null;

        // Tahap 1: Kurangi batas pengeluaran awal dengan pengeluaran tak terduga
        $remainingAfterUnexpected = $initialSpendingLimit - $unexpectedExpense;

        // Tahap 2: Kunci total Biaya Tetap agar nilainya utuh
        $fixedBase = $optimization['fixedAllocations'];
        $variableBase = $optimization['variableAllocations'];
        $totalFixedCost = (int) $optimization['totalFixedCost'];
        $totalVariableAvg = (int) $optimization['totalVariableAvg'];

        // Tahap 3: Sisa dana yang tersedia untuk kategori pengeluaran fleksibel
        $initialForVariable = max(0, $initialSpendingLimit - $totalFixedCost);
        $remainingForVariable = $remainingAfterUnexpected - $totalFixedCost;
        $isFeasible = $remainingAfterUnexpected >= 0 && $remainingForVariable >= 0;
        $deficit = $isFeasible ? 0 : abs($remainingForVariable);

        // Siapkan daftar Biaya Tetap (selalu terkunci, tidak berubah)
        $fixedItems = array_map(fn (array $cat) => [
            'category_id' => $cat['category_id'],
            'name' => $cat['name'],
            'is_fixed' => true,
            'share_percent' => null,
            'initial_limit' => $cat['current_avg'],
            'rebudgeted_limit' => $cat['current_avg'],
            'difference' => 0,
        ], $fixedBase);

        // Hitung anggaran awal kategori fleksibel berdasarkan proporsi kebiasaan harian
        $initialVariableById = $this->distributeProportional($variableBase, $totalVariableAvg, $initialForVariable);

        // Hitung hasil re-budgeting terbaru untuk kategori fleksibel
        $rebudgetedVariableById = $isFeasible
            ? $this->distributeProportional($variableBase, $totalVariableAvg, $remainingForVariable)
            : array_fill_keys(array_column($variableBase, 'category_id'), 0);

        $variableItems = [];
        foreach ($variableBase as $cat) {
            $id = $cat['category_id'];
            $sharePercent = $totalVariableAvg > 0
                ? round(($cat['current_avg'] / $totalVariableAvg) * 100, 1)
                : 0.0;
            $initialLimit = $initialVariableById[$id] ?? 0;
            $rebudgetedLimit = $rebudgetedVariableById[$id] ?? 0;

            $variableItems[] = [
                'category_id' => $id,
                'name' => $cat['name'],
                'is_fixed' => false,
                'share_percent' => $sharePercent,
                'current_avg' => $cat['current_avg'],
                'initial_limit' => $initialLimit,
                'rebudgeted_limit' => $rebudgetedLimit,
                'difference' => $rebudgetedLimit - $initialLimit,
            ];
        }

        if (! $isFeasible) {
            $message = 'Sisa anggaran setelah pengeluaran tak terduga (' . Format::rupiah($remainingAfterUnexpected)
                . ') tidak mencukupi untuk menutup total Biaya Tetap terkunci (' . Format::rupiah($totalFixedCost)
                . '). Terdapat kekurangan sebesar ' . Format::rupiah($deficit)
                . ' yang perlu ditutup dari dana darurat atau penurunan target tabungan.';
        } elseif ($unexpectedExpense === 0) {
            $message = 'Belum ada pengeluaran tak terduga yang disimulasikan. Masukkan nominal pengeluaran tak terduga untuk melihat penyesuaian anggaran otomatis pada kategori fleksibel.';
        } else {
            $message = 'Re-budgeting otomatis berhasil. Seluruh Biaya Tetap (' . Format::rupiah($totalFixedCost)
                . ') dikunci utuh, dan sisa anggaran ' . Format::rupiah($remainingForVariable)
                . ' telah dibagi ulang secara proporsional ke kategori pengeluaran fleksibel.';
        }

        return [
            'nextMonth' => $optimization['nextMonth'],
            'defaultInitialLimit' => $defaultInitialLimit,
            'initialSpendingLimit' => $initialSpendingLimit,
            'unexpectedExpense' => $unexpectedExpense,
            'unexpectedNote' => $unexpectedNote,
            'remainingAfterUnexpected' => $remainingAfterUnexpected,
            'totalFixedCost' => $totalFixedCost,
            'initialForVariable' => $initialForVariable,
            'remainingForVariable' => $remainingForVariable,
            'isFeasible' => $isFeasible,
            'deficit' => $deficit,
            'fixedItems' => $fixedItems,
            'variableItems' => $variableItems,
            'allItems' => array_merge($fixedItems, $variableItems),
            'message' => $message,
        ];
    }

    /**
     * Evaluasi historis bulan terpilih & pembaruan metode prediksi otomatis.
     * Biaya Tetap (is_fixed) tetap dikunci utuh saat menghitung batas bulan berikutnya.
     */
    public function evaluate(?string $requestedMonth = null): array
    {
        $prediction = $this->predictionService->analyze();
        $allMonths = $prediction['allMonths'];
        $monthKeys = array_column($allMonths, 'month');

        if (count($monthKeys) === 0) {
            return [
                'prediction' => $prediction,
                'availableMonths' => [],
                'selectedMonth' => null,
                'selectedMonthLabel' => '-',
                'nextMonthLabel' => '-',
                'totalTransactions' => 0,
                'latestDateFormatted' => '-',
                'items' => [],
                'summaryCounts' => ['aman' => 0, 'waspada' => 0, 'melebihi' => 0],
            ];
        }

        $evaluableMonths = count($allMonths) > 1 ? array_slice($allMonths, 1) : $allMonths;
        $evaluableKeys = array_column($evaluableMonths, 'month');

        $completeMonths = $prediction['completeMonths'];
        $defaultMonth = count($completeMonths) > 1
            ? $completeMonths[count($completeMonths) - 1]['month']
            : $evaluableKeys[count($evaluableKeys) - 1];

        $selectedMonth = ($requestedMonth && in_array($requestedMonth, $monthKeys, true))
            ? $requestedMonth
            : $defaultMonth;

        $nextMonthYm = Carbon::createFromFormat('Y-m', $selectedMonth)->addMonth()->format('Y-m');
        $priorMonths = array_values(array_filter($monthKeys, fn (string $m) => $m < $selectedMonth));

        $expenseCategories = Category::query()
            ->where(function ($query) {
                $query->whereHas('transactions', fn ($q) => $q->where('type', 'expense'))
                    ->orWhere(fn ($q) => $q->where('is_fixed', true)->whereNotNull('fixed_amount')->where('fixed_amount', '>', 0));
            })
            ->orderByDesc('is_fixed')
            ->orderBy('name')
            ->get();

        $actualsByCat = Transaction::query()
            ->selectRaw('category_id, SUM(amount) as total')
            ->where('type', 'expense')
            ->whereRaw("DATE_FORMAT(date, '%Y-%m') = ?", [$selectedMonth])
            ->groupBy('category_id')
            ->pluck('total', 'category_id');

        $priorAverages = $this->getPriorAverages($priorMonths);

        $storedBudgets = Budget::where('month', $selectedMonth)
            ->pluck('limit_amount', 'category_id');

        $items = [];
        $summaryCounts = ['aman' => 0, 'waspada' => 0, 'melebihi' => 0];

        foreach ($expenseCategories as $cat) {
            $actual = (int) ($actualsByCat[$cat->id] ?? 0);
            $priorAvg = (int) ($priorAverages[$cat->id] ?? $actual);
            $isFixed = (bool) $cat->is_fixed;

            if ($isFixed && $cat->fixed_amount > 0) {
                $currentLimit = (int) $cat->fixed_amount;
            } else {
                $currentLimit = (int) ($storedBudgets[$cat->id] ?? $priorAvg);
                if ($currentLimit <= 0 && $actual > 0) {
                    $currentLimit = $actual;
                }
            }

            $ratio = $currentLimit > 0 ? ($actual / $currentLimit) * 100 : 0.0;
            $status = $this->determineStatus($ratio);
            $summaryCounts[$status['key']]++;

            // Biaya Tetap tidak diubah porsinya; Biaya Fleksibel menyesuaikan 50% batas lama + 50% realisasi
            if ($isFixed) {
                $nextLimit = $currentLimit;
            } else {
                $nextLimitRaw = ($currentLimit * 0.5) + ($actual * 0.5);
                $nextLimit = max(0, (int) (round($nextLimitRaw / 1000) * 1000));
            }

            Budget::updateOrCreate(
                [
                    'category_id' => $cat->id,
                    'month' => $nextMonthYm,
                ],
                [
                    'limit_amount' => $nextLimit,
                ]
            );

            $items[] = [
                'category_id' => $cat->id,
                'name' => $cat->name,
                'is_fixed' => $isFixed,
                'current_limit' => $currentLimit,
                'actual' => $actual,
                'ratio' => round($ratio, 1),
                'status' => $status,
                'next_limit' => $nextLimit,
                'limit_delta' => $nextLimit - $currentLimit,
                'advice' => $isFixed
                    ? "Kategori Biaya Tetap — nominal dikunci utuh sebesar " . Format::rupiah($currentLimit) . " agar kewajiban bulanan tetap terpenuhi."
                    : $this->buildAdvice($cat->name, $actual, $currentLimit, $ratio, $status['key']),
            ];
        }

        $totalTransactions = Transaction::count();
        $latestTx = Transaction::orderByDesc('date')->orderByDesc('id')->first();

        return [
            'prediction' => $prediction,
            'availableMonths' => array_map(fn (array $m) => [
                'value' => $m['month'],
                'label' => $m['label'] . ($m['is_complete'] ? '' : ' (Berjalan)'),
            ], $evaluableMonths),
            'selectedMonth' => $selectedMonth,
            'selectedMonthLabel' => Format::monthLabel($selectedMonth),
            'nextMonthLabel' => Format::monthLabel($nextMonthYm),
            'totalTransactions' => $totalTransactions,
            'latestDateFormatted' => $latestTx ? $latestTx->date->translatedFormat('d M Y') : '-',
            'items' => $items,
            'summaryCounts' => $summaryCounts,
        ];
    }

    /**
     * Bagi nominal dana secara proporsional sesuai kebiasaan harian kategori fleksibel.
     */
    private function distributeProportional(array $variableCategories, int $totalVariableAvg, int $budgetPool): array
    {
        $distributed = [];
        $count = count($variableCategories);

        if ($count === 0) {
            return [];
        }

        if ($budgetPool <= 0 || $totalVariableAvg <= 0) {
            foreach ($variableCategories as $cat) {
                $distributed[$cat['category_id']] = 0;
            }

            return $distributed;
        }

        $sum = 0;
        foreach ($variableCategories as $cat) {
            $share = $cat['current_avg'] / $totalVariableAvg;
            $amount = (int) round($budgetPool * $share);
            $distributed[$cat['category_id']] = $amount;
            $sum += $amount;
        }

        // Sesuaikan selisih pembulatan pada kategori fleksibel pertama agar jumlah persis sama dengan $budgetPool
        if ($sum !== $budgetPool) {
            $firstId = $variableCategories[0]['category_id'];
            $distributed[$firstId] = max(0, $distributed[$firstId] + ($budgetPool - $sum));
        }

        return $distributed;
    }

    private function getPriorAverages(array $priorMonths): array
    {
        $count = count($priorMonths);
        if ($count === 0) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, $count, '?'));

        $rows = Transaction::query()
            ->selectRaw('category_id, SUM(amount) as total')
            ->where('type', 'expense')
            ->whereRaw("DATE_FORMAT(date, '%Y-%m') IN ({$placeholders})", $priorMonths)
            ->groupBy('category_id')
            ->get();

        $averages = [];
        foreach ($rows as $row) {
            $averages[$row->category_id] = (int) round($row->total / $count);
        }

        return $averages;
    }

    private function determineStatus(float $ratio): array
    {
        if ($ratio < 80) {
            return [
                'key' => 'aman',
                'label' => 'Aman',
                'badge_class' => 'bg-emerald-50 text-emerald-700 border-emerald-200/80 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800/70',
                'bar_class' => 'bg-emerald-500',
            ];
        }

        if ($ratio <= 100) {
            return [
                'key' => 'waspada',
                'label' => 'Waspada',
                'badge_class' => 'bg-amber-50 text-amber-800 border-amber-200/80 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-800/70',
                'bar_class' => 'bg-amber-500',
            ];
        }

        return [
            'key' => 'melebihi',
            'label' => 'Melebihi',
            'badge_class' => 'bg-rose-50 text-rose-700 border-rose-200/80 dark:bg-rose-950/60 dark:text-rose-300 dark:border-rose-800/70',
            'bar_class' => 'bg-rose-500',
        ];
    }

    private function buildAdvice(string $categoryName, int $actual, int $limit, float $ratio, string $statusKey): string
    {
        $pct = number_format($ratio, 1, ',', '.');

        if ($statusKey === 'aman') {
            if ($actual === 0) {
                return "Belum ada pengeluaran pada {$categoryName}; pertahankan kendali sesuai batas anggaran.";
            }

            return "Pengeluaran {$categoryName} aman ({$pct}% dari batas); pertahankan pola belanja seperti ini.";
        }

        if ($statusKey === 'waspada') {
            return "Pengeluaran {$categoryName} sudah {$pct}% dari batas; tahan transaksi tambahan hingga akhir bulan.";
        }

        $over = Format::rupiah($actual - $limit);

        return "Pengeluaran {$categoryName} melebihi batas sebesar {$over}; kurangi frekuensi transaksi kategori ini bulan depan.";
    }
}
