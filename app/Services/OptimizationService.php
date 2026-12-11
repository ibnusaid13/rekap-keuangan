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
     * berdasarkan target tabungan pengguna, dengan mengunci Biaya Tetap (Fixed Cost)
     * agar tidak dipotong atau diubah porsinya.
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

        // Hitung rata-rata pengeluaran per kategori (termasuk kategori biaya tetap baru)
        $categoryAverages = $this->getCategoryAverages($completeMonthKeys, $monthCount);

        $fixedCategories = array_values(array_filter($categoryAverages, fn (array $c) => $c['is_fixed']));
        $variableCategories = array_values(array_filter($categoryAverages, fn (array $c) => ! $c['is_fixed']));

        $totalFixedCost = array_sum(array_column($fixedCategories, 'current_avg'));
        $totalVariableAvg = array_sum(array_column($variableCategories, 'current_avg'));
        $totalCurrentAvg = $totalFixedCost + $totalVariableAvg;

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
        $availableForVariable = $spendingLimit - $totalFixedCost;

        // Biaya tetap selalu terkunci utuh
        $fixedAllocations = array_map(fn (array $cat) => [
            'category_id' => $cat['category_id'],
            'name' => $cat['name'],
            'is_fixed' => true,
            'is_leisure' => false,
            'share_percent' => null,
            'current_avg' => $cat['current_avg'],
            'suggested_limit' => $cat['current_avg'],
            'difference' => 0,
        ], $fixedCategories);

        // Cek apakah target tabungan mustahil tercapai (tidak cukup untuk biaya tetap)
        if ($spendingLimit <= 0 || $availableForVariable < 0) {
            $reason = $spendingLimit <= 0
                ? 'Target tabungan melebihi atau sama dengan prediksi pemasukan bulan depan. Turunkan target tabungan agar anggaran kebutuhan pokok tetap tersedia.'
                : 'Batas pengeluaran maksimal (' . \App\Support\Format::rupiah($spendingLimit) . ') tidak cukup untuk menutup total Biaya Tetap terkunci (' . \App\Support\Format::rupiah($totalFixedCost) . '). Turunkan target tabungan Anda.';

            return [
                'nextMonth' => $nextMonth,
                'predictedIncome' => $predictedIncome,
                'targetSavings' => $targetSavings,
                'spendingLimit' => $spendingLimit,
                'totalFixedCost' => $totalFixedCost,
                'totalVariableAvg' => $totalVariableAvg,
                'availableForVariable' => $availableForVariable,
                'totalCurrentAvg' => $totalCurrentAvg,
                'isFeasible' => false,
                'needsSavingCut' => true,
                'needsEssentialCut' => true,
                'message' => $reason,
                'fixedAllocations' => $fixedAllocations,
                'variableAllocations' => [],
                'allocations' => [],
                'monthlySavingsReport' => $monthlySavingsReport,
            ];
        }

        $needsSavingCut = $availableForVariable < $totalVariableAvg;
        $needsEssentialCut = false;

        if ($totalCurrentAvg <= 0 || count($categoryAverages) === 0) {
            return [
                'nextMonth' => $nextMonth,
                'predictedIncome' => $predictedIncome,
                'targetSavings' => $targetSavings,
                'spendingLimit' => $spendingLimit,
                'totalFixedCost' => $totalFixedCost,
                'totalVariableAvg' => $totalVariableAvg,
                'availableForVariable' => $availableForVariable,
                'totalCurrentAvg' => 0,
                'isFeasible' => true,
                'needsSavingCut' => false,
                'needsEssentialCut' => false,
                'message' => 'Belum ada data pengeluaran lengkap untuk dibagi per kategori.',
                'fixedAllocations' => [],
                'variableAllocations' => [],
                'allocations' => [],
                'monthlySavingsReport' => $monthlySavingsReport,
            ];
        }

        if ($totalVariableAvg <= 0 || count($variableCategories) === 0) {
            $variableAllocations = [];
            $message = 'Seluruh biaya tetap telah dikunci utuh. Belum ada kategori pengeluaran fleksibel untuk dibagi.';
        } elseif (! $needsSavingCut) {
            // Sisa dana fleksibel cukup longgar: bagi sesuai proporsi kebiasaan harian kategori fleksibel
            $variableAllocations = $this->allocateVariableByShare($variableCategories, $totalVariableAvg, $availableForVariable);
            $message = 'Target tabungan realistis. Biaya tetap dikunci utuh dan sisa dana dibagi proporsional ke kategori pengeluaran fleksibel.';
        } else {
            // Harus berhemat pada kategori fleksibel: kurangi Jajan / Hiburan lebih dulu, biaya tetap tetap utuh
            [$variableAllocations, $needsEssentialCut] = $this->allocateVariableWithPriorityCut(
                $variableCategories,
                $totalVariableAvg,
                $availableForVariable
            );

            $message = $needsEssentialCut
                ? 'Target tabungan cukup ketat. Biaya tetap tetap dikunci utuh, kategori Jajan / Hiburan dipangkas maksimal, dan kategori fleksibel lain disesuaikan proporsional.'
                : 'Biaya tetap dikunci utuh, dan penghematan difokuskan terlebih dahulu pada kategori fleksibel Jajan / Hiburan.';
        }

        $allocations = array_merge($fixedAllocations, $variableAllocations);

        return [
            'nextMonth' => $nextMonth,
            'predictedIncome' => $predictedIncome,
            'targetSavings' => $targetSavings,
            'spendingLimit' => $spendingLimit,
            'totalFixedCost' => $totalFixedCost,
            'totalVariableAvg' => $totalVariableAvg,
            'availableForVariable' => $availableForVariable,
            'totalCurrentAvg' => $totalCurrentAvg,
            'isFeasible' => true,
            'needsSavingCut' => $needsSavingCut,
            'needsEssentialCut' => $needsEssentialCut,
            'message' => $message,
            'fixedAllocations' => $fixedAllocations,
            'variableAllocations' => $variableAllocations,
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
        $results = [];
        $seenIds = [];

        if ($monthCount > 0) {
            $placeholders = implode(',', array_fill(0, $monthCount, '?'));

            $rows = Category::query()
                ->select('categories.id', 'categories.name', 'categories.is_fixed', 'categories.fixed_amount')
                ->selectRaw('COALESCE(SUM(transactions.amount), 0) as total_amount')
                ->join('transactions', 'transactions.category_id', '=', 'categories.id')
                ->where('transactions.type', 'expense')
                ->whereRaw("DATE_FORMAT(transactions.date, '%Y-%m') IN ({$placeholders})", $completeMonthKeys)
                ->groupBy('categories.id', 'categories.name', 'categories.is_fixed', 'categories.fixed_amount')
                ->orderByDesc('total_amount')
                ->get();

            foreach ($rows as $row) {
                $isFixed = (bool) $row->is_fixed;
                $fixedAmount = $row->fixed_amount !== null ? (int) $row->fixed_amount : 0;
                $historicalAvg = (int) round($row->total_amount / $monthCount);
                $baseline = ($isFixed && $fixedAmount > 0) ? $fixedAmount : $historicalAvg;

                $results[] = [
                    'category_id' => $row->id,
                    'name' => $row->name,
                    'is_fixed' => $isFixed,
                    'current_avg' => $baseline,
                    'is_leisure' => ! $isFixed && $this->isLeisureCategory($row->name),
                ];
                $seenIds[] = $row->id;
            }
        }

        // Sertakan juga kategori Biaya Tetap yang sudah memiliki nominal tetap (misal Cicilan Paylater baru)
        $extraFixedCategories = Category::query()
            ->where('is_fixed', true)
            ->whereNotNull('fixed_amount')
            ->where('fixed_amount', '>', 0)
            ->when(count($seenIds) > 0, fn ($q) => $q->whereNotIn('id', $seenIds))
            ->orderByDesc('fixed_amount')
            ->get();

        foreach ($extraFixedCategories as $cat) {
            $results[] = [
                'category_id' => $cat->id,
                'name' => $cat->name,
                'is_fixed' => true,
                'current_avg' => (int) $cat->fixed_amount,
                'is_leisure' => false,
            ];
        }

        return $results;
    }

    private function isLeisureCategory(string $name): bool
    {
        $lower = mb_strtolower($name);

        return str_contains($lower, 'jajan') || str_contains($lower, 'hiburan');
    }

    private function allocateVariableByShare(array $categories, int $totalVariableAvg, int $availableForVariable): array
    {
        $allocations = [];
        $allocatedSum = 0;

        foreach ($categories as $cat) {
            $share = $cat['current_avg'] / $totalVariableAvg;
            $suggested = (int) round($availableForVariable * $share);
            $allocatedSum += $suggested;

            $allocations[] = [
                'category_id' => $cat['category_id'],
                'name' => $cat['name'],
                'is_fixed' => false,
                'is_leisure' => $cat['is_leisure'],
                'share_percent' => round($share * 100, 1),
                'current_avg' => $cat['current_avg'],
                'suggested_limit' => $suggested,
                'difference' => $suggested - $cat['current_avg'],
            ];
        }

        // Sesuaikan selisih pembulatan pada kategori fleksibel pertama agar totalnya persis sama
        if (count($allocations) > 0 && $allocatedSum !== $availableForVariable) {
            $diff = $availableForVariable - $allocatedSum;
            $allocations[0]['suggested_limit'] = max(0, $allocations[0]['suggested_limit'] + $diff);
            $allocations[0]['difference'] = $allocations[0]['suggested_limit'] - $allocations[0]['current_avg'];
        }

        return $allocations;
    }

    private function allocateVariableWithPriorityCut(array $categories, int $totalVariableAvg, int $availableForVariable): array
    {
        $neededCut = $totalVariableAvg - $availableForVariable;
        $remainingCut = $neededCut;

        // Tahap 1: Kurangi kategori fleksibel Jajan / Hiburan terlebih dahulu
        $suggestedById = [];
        $otherVariable = [];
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
                    $otherVariable[] = $cat;
                    $otherTotal += $cat['current_avg'];
                }
            }
        }

        // Tahap 2: Jika masih kurang, pangkas kategori fleksibel lain secara proporsional
        $needsEssentialCut = $remainingCut > 0;
        if ($needsEssentialCut && $otherTotal > 0) {
            foreach ($otherVariable as $cat) {
                $id = $cat['category_id'];
                $cut = (int) round($remainingCut * ($cat['current_avg'] / $otherTotal));
                $suggestedById[$id] = max(0, $cat['current_avg'] - $cut);
            }
        }

        // Pastikan jumlah total kategori fleksibel pas sama dengan $availableForVariable
        $currentSum = array_sum($suggestedById);
        if ($currentSum !== $availableForVariable && count($categories) > 0) {
            $adjustId = $categories[0]['category_id'];
            foreach ($categories as $cat) {
                if ($suggestedById[$cat['category_id']] > 0) {
                    $adjustId = $cat['category_id'];
                    break;
                }
            }
            $suggestedById[$adjustId] = max(0, $suggestedById[$adjustId] + ($availableForVariable - $currentSum));
        }

        $allocations = [];
        foreach ($categories as $cat) {
            $suggested = $suggestedById[$cat['category_id']];
            $allocations[] = [
                'category_id' => $cat['category_id'],
                'name' => $cat['name'],
                'is_fixed' => false,
                'is_leisure' => $cat['is_leisure'],
                'share_percent' => round(($cat['current_avg'] / $totalVariableAvg) * 100, 1),
                'current_avg' => $cat['current_avg'],
                'suggested_limit' => $suggested,
                'difference' => $suggested - $cat['current_avg'],
            ];
        }

        return [$allocations, $needsEssentialCut];
    }
}
