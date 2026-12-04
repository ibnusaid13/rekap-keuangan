<?php

namespace App\Services;

use App\Models\Category;
use App\Models\SavingsTarget;

class OptimizationService
{
    public function __construct(
        private readonly PredictionService $predictionService
    ) {}

    /**
     * Hitung batas pengeluaran bulan depan dan alokasi tiap kategori
     * berdasarkan target tabungan pengguna.
     */
    public function simulate(?int $targetSavings = null): array
    {
        $prediction = $this->predictionService->analyze();
        $completeMonths = $prediction['completeMonths'];
        $completeMonthKeys = array_column($completeMonths, 'month');
        $monthCount = count($completeMonthKeys);

        $predictedIncome = $prediction['nextForecast']['income_ma'];
        $nextMonth = $prediction['nextMonth'];
        $monthlySavingsReport = $this->buildMonthlySavingsReport($prediction['allMonths']);

        // Hitung rata-rata pengeluaran sekarang per kategori dari bulan lengkap
        $categoryAverages = $this->getCategoryAverages($completeMonthKeys, $monthCount);
        $totalCurrentAvg = array_sum(array_column($categoryAverages, 'current_avg'));

        // Default target tabungan dari data target bulan tersebut jika ada
        if ($targetSavings === null) {
            $savedTarget = SavingsTarget::where('month', $nextMonth['month'])->value('target_amount');
            if ($savedTarget !== null) {
                $targetSavings = (int) $savedTarget;
            } else {
                $defaultSavings = max(0, $predictedIncome - $totalCurrentAvg);
                $targetSavings = (int) (floor($defaultSavings / 50000) * 50000);
            }
        }

        $targetSavings = max(0, $targetSavings);
        $spendingLimit = $predictedIncome - $targetSavings;

        // Cek apakah target tabungan mustahil tercapai
        if ($spendingLimit <= 0) {
            return [
                'nextMonth' => $nextMonth,
                'predictedIncome' => $predictedIncome,
                'targetSavings' => $targetSavings,
                'spendingLimit' => $spendingLimit,
                'totalCurrentAvg' => $totalCurrentAvg,
                'isFeasible' => false,
                'needsSavingCut' => true,
                'needsEssentialCut' => true,
                'message' => 'Target tabungan melebihi atau sama dengan prediksi pemasukan bulan depan. Turunkan target tabungan agar anggaran kebutuhan pokok tetap tersedia.',
                'allocations' => [],
                'monthlySavingsReport' => $monthlySavingsReport,
            ];
        }

        $needsSavingCut = $spendingLimit < $totalCurrentAvg;
        $needsEssentialCut = false;

        if ($totalCurrentAvg <= 0 || count($categoryAverages) === 0) {
            return [
                'nextMonth' => $nextMonth,
                'predictedIncome' => $predictedIncome,
                'targetSavings' => $targetSavings,
                'spendingLimit' => $spendingLimit,
                'totalCurrentAvg' => 0,
                'isFeasible' => true,
                'needsSavingCut' => false,
                'needsEssentialCut' => false,
                'message' => 'Belum ada data pengeluaran lengkap untuk dibagi per kategori.',
                'allocations' => [],
                'monthlySavingsReport' => $monthlySavingsReport,
            ];
        }

        if (! $needsSavingCut) {
            // Batas cukup longgar: bagi sesuai rata-rata porsi tiap kategori
            $allocations = $this->allocateByShare($categoryAverages, $totalCurrentAvg, $spendingLimit);
            $message = 'Target tabungan realistis. Seluruh kategori masih aman dengan porsi pengeluaran rata-rata saat ini.';
        } else {
            // Harus berhemat: kurangi Jajan / Hiburan lebih dulu, baru kategori lain
            [$allocations, $needsEssentialCut] = $this->allocateWithPriorityCut(
                $categoryAverages,
                $totalCurrentAvg,
                $spendingLimit
            );

            $message = $needsEssentialCut
                ? 'Target tabungan cukup ketat. Kategori Jajan / Hiburan sudah dipangkas maksimal dan kategori lain ikut disesuaikan secara proporsional.'
                : 'Penghematan difokuskan terlebih dahulu pada kategori Jajan / Hiburan sehingga kebutuhan pokok tetap terjaga.';
        }

        return [
            'nextMonth' => $nextMonth,
            'predictedIncome' => $predictedIncome,
            'targetSavings' => $targetSavings,
            'spendingLimit' => $spendingLimit,
            'totalCurrentAvg' => $totalCurrentAvg,
            'isFeasible' => true,
            'needsSavingCut' => $needsSavingCut,
            'needsEssentialCut' => $needsEssentialCut,
            'message' => $message,
            'allocations' => $allocations,
            'monthlySavingsReport' => $monthlySavingsReport,
        ];
    }

    private function buildMonthlySavingsReport(array $allMonths): array
    {
        $targetsByMonth = SavingsTarget::orderBy('month')->get()->keyBy('month');
        $items = [];
        $totalTarget = 0;
        $totalActual = 0;
        $achievedCount = 0;

        foreach ($allMonths as $m) {
            $ym = $m['month'];
            $saved = $targetsByMonth->get($ym);
            $targetAmount = $saved ? (int) $saved->target_amount : 0;
            $actualSavings = $m['income'] - $m['expense'];
            $difference = $actualSavings - $targetAmount;
            $percent = $targetAmount > 0 ? round(max(0, ($actualSavings / $targetAmount) * 100), 1) : 0.0;
            $achieved = $targetAmount > 0 && $actualSavings >= $targetAmount;

            $totalTarget += $targetAmount;
            $totalActual += $actualSavings;
            if ($achieved) {
                $achievedCount++;
            }

            $items[] = [
                'month' => $ym,
                'label' => $m['label'],
                'is_complete' => $m['is_complete'],
                'income' => $m['income'],
                'expense' => $m['expense'],
                'actual_savings' => $actualSavings,
                'target_amount' => $targetAmount,
                'notes' => $saved?->notes ?? '',
                'difference' => $difference,
                'percent' => $percent,
                'achieved' => $achieved,
            ];
        }

        return [
            'items' => $items,
            'summary' => [
                'total_target' => $totalTarget,
                'total_actual' => $totalActual,
                'achieved_count' => $achievedCount,
                'total_months' => count($items),
            ],
        ];
    }

    private function getCategoryAverages(array $completeMonthKeys, int $monthCount): array
    {
        if ($monthCount === 0) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, $monthCount, '?'));

        $rows = Category::query()
            ->select('categories.id', 'categories.name')
            ->selectRaw('COALESCE(SUM(transactions.amount), 0) as total_amount')
            ->join('transactions', 'transactions.category_id', '=', 'categories.id')
            ->where('transactions.type', 'expense')
            ->whereRaw("DATE_FORMAT(transactions.date, '%Y-%m') IN ({$placeholders})", $completeMonthKeys)
            ->groupBy('categories.id', 'categories.name')
            ->orderByDesc('total_amount')
            ->get();

        return $rows->map(function ($row) use ($monthCount) {
            $avg = (int) round($row->total_amount / $monthCount);

            return [
                'category_id' => $row->id,
                'name' => $row->name,
                'current_avg' => $avg,
                'is_leisure' => $this->isLeisureCategory($row->name),
            ];
        })->values()->all();
    }

    private function isLeisureCategory(string $name): bool
    {
        $lower = mb_strtolower($name);

        return str_contains($lower, 'jajan') || str_contains($lower, 'hiburan');
    }

    private function allocateByShare(array $categories, int $totalCurrentAvg, int $spendingLimit): array
    {
        $allocations = [];
        $allocatedSum = 0;

        foreach ($categories as $index => $cat) {
            $share = $cat['current_avg'] / $totalCurrentAvg;
            $suggested = (int) round($spendingLimit * $share);
            $allocatedSum += $suggested;

            $allocations[] = [
                'category_id' => $cat['category_id'],
                'name' => $cat['name'],
                'is_leisure' => $cat['is_leisure'],
                'share_percent' => round($share * 100, 1),
                'current_avg' => $cat['current_avg'],
                'suggested_limit' => $suggested,
                'difference' => $suggested - $cat['current_avg'],
            ];
        }

        // Sesuaikan selisih pembulatan pada kategori pertama agar totalnya persis sama dengan batas pengeluaran
        if (count($allocations) > 0 && $allocatedSum !== $spendingLimit) {
            $diff = $spendingLimit - $allocatedSum;
            $allocations[0]['suggested_limit'] += $diff;
            $allocations[0]['difference'] = $allocations[0]['suggested_limit'] - $allocations[0]['current_avg'];
        }

        return $allocations;
    }

    private function allocateWithPriorityCut(array $categories, int $totalCurrentAvg, int $spendingLimit): array
    {
        $neededCut = $totalCurrentAvg - $spendingLimit;
        $remainingCut = $neededCut;

        // Tahap 1: Kurangi kategori Jajan / Hiburan terlebih dahulu
        $suggestedById = [];
        $otherCategories = [];
        $otherTotal = 0;

        foreach ($categories as $cat) {
            $id = $cat['category_id'];
            if ($cat['is_leisure'] && $remainingCut > 0) {
                $cut = min($remainingCut, $cat['current_avg']);
                $suggestedById[$id] = $cat['current_avg'] - $cut;
                $remainingCut -= $cut;
            } else {
                $suggestedById[$id] = $cat['current_avg'];
                if (! $cat['is_leisure']) {
                    $otherCategories[] = $cat;
                    $otherTotal += $cat['current_avg'];
                }
            }
        }

        // Tahap 2: Jika masih kurang, pangkas kategori lain secara proporsional
        $needsEssentialCut = $remainingCut > 0;
        if ($needsEssentialCut && $otherTotal > 0) {
            foreach ($otherCategories as $cat) {
                $id = $cat['category_id'];
                $cut = (int) round($remainingCut * ($cat['current_avg'] / $otherTotal));
                $suggestedById[$id] = max(0, $cat['current_avg'] - $cut);
            }
        }

        // Pastikan jumlah total pas sama dengan $spendingLimit
        $currentSum = array_sum($suggestedById);
        if ($currentSum !== $spendingLimit && count($categories) > 0) {
            $adjustId = $categories[0]['category_id'];
            foreach ($categories as $cat) {
                if ($suggestedById[$cat['category_id']] > 0) {
                    $adjustId = $cat['category_id'];
                    break;
                }
            }
            $suggestedById[$adjustId] = max(0, $suggestedById[$adjustId] + ($spendingLimit - $currentSum));
        }

        $allocations = [];
        foreach ($categories as $cat) {
            $suggested = $suggestedById[$cat['category_id']];
            $allocations[] = [
                'category_id' => $cat['category_id'],
                'name' => $cat['name'],
                'is_leisure' => $cat['is_leisure'],
                'share_percent' => round(($cat['current_avg'] / $totalCurrentAvg) * 100, 1),
                'current_avg' => $cat['current_avg'],
                'suggested_limit' => $suggested,
                'difference' => $suggested - $cat['current_avg'],
            ];
        }

        return [$allocations, $needsEssentialCut];
    }
}
