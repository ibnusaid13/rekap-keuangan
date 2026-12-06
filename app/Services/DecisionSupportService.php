<?php

namespace App\Services;

use App\Models\SavingsTarget;
use App\Models\Transaction;
use App\Support\Format;

class DecisionSupportService
{
    public function __construct(
        private readonly PredictionService $predictionService,
        private readonly OptimizationService $optimizationService,
        private readonly AdaptiveBudgetService $adaptiveBudgetService
    ) {}

    /**
     * Gabungkan hasil Dashboard (Traditional BI) + Prediksi, Optimasi, Adaptif (Intelligent BI)
     * menjadi rekomendasi & keputusan keuangan pribadi (Financial Decision Support).
     */
    public function analyze(?string $itemName = null, ?int $itemCost = null, string $itemPriority = 'wants'): array
    {
        $prediction = $this->predictionService->analyze();
        $optimization = $this->optimizationService->simulate();
        $adaptive = $this->adaptiveBudgetService->evaluate();

        $completeMonths = $prediction['completeMonths'];
        $completeCount = count($completeMonths);

        $completeIncome = array_sum(array_column($completeMonths, 'income'));
        $completeExpense = array_sum(array_column($completeMonths, 'expense'));
        $avgMonthlyExpense = $completeCount > 0 ? (int) round($completeExpense / $completeCount) : 0;

        $totalIncomeAll = (int) Transaction::where('type', 'income')->sum('amount');
        $totalExpenseAll = (int) Transaction::where('type', 'expense')->sum('amount');
        $currentBalance = $totalIncomeAll - $totalExpenseAll;

        // 1. Hitung 4 Indikator Skor Kesehatan Keuangan (masing-masing maks 25 poin = total 100)
        // a) Rasio Tabungan (Savings Rate) - ideal >= 25% dapat 25 poin penuh
        $savingsRate = $completeIncome > 0
            ? round((($completeIncome - $completeExpense) / $completeIncome) * 100, 1)
            : 0.0;
        $savingsScore = (int) round(min(25, max(0, ($savingsRate / 25) * 25)));

        // b) Disiplin Anggaran Kategori (dari evaluasi Adaptif)
        $totalCat = count($adaptive['items']);
        $safeOrWarnCat = ($adaptive['summaryCounts']['aman'] ?? 0) + ($adaptive['summaryCounts']['waspada'] ?? 0);
        $disciplineRate = $totalCat > 0 ? round(($safeOrWarnCat / $totalCat) * 100, 1) : 100.0;
        $disciplineScore = (int) round(($disciplineRate / 100) * 25);

        // c) Pencapaian Target Tabungan Bulanan (bulan lengkap)
        $completeSavingsItems = array_values(array_filter(
            $optimization['monthlySavingsReport']['items'],
            fn (array $item) => $item['is_complete']
        ));
        $achievedComplete = count(array_filter($completeSavingsItems, fn (array $item) => $item['achieved']));
        $goalRate = count($completeSavingsItems) > 0
            ? round(($achievedComplete / count($completeSavingsItems)) * 100, 1)
            : 0.0;
        $goalScore = (int) round(($goalRate / 100) * 25);

        // d) Ketahanan Kas / Dana Darurat (Cash Runway dalam bulan, ideal >= 3 bulan = 25 poin)
        $runwayMonths = $avgMonthlyExpense > 0
            ? round($currentBalance / $avgMonthlyExpense, 1)
            : 0.0;
        $runwayScore = (int) round(min(25, max(0, ($runwayMonths / 3) * 25)));

        $totalScore = $savingsScore + $disciplineScore + $goalScore + $runwayScore;
        $healthStatus = $this->resolveHealthStatus($totalScore);

        // 2. Angka Kunci Bulan Depan untuk Pengambilan Keputusan
        $nextMonth = $prediction['nextMonth'];
        $predictedIncome = $prediction['nextForecast']['income_ma'];
        $predictedExpense = $prediction['nextForecast']['recommended'];
        $nextSavingsTarget = (int) (SavingsTarget::where('month', $nextMonth['month'])->value('target_amount')
            ?? $optimization['targetSavings']);

        $safeSpendingCap = max(0, $predictedIncome - $nextSavingsTarget);
        $dailySafeLimit = (int) round($safeSpendingCap / 30);
        $projectedFreeBuffer = $predictedIncome - $predictedExpense - $nextSavingsTarget;

        // 3. Daftar Keputusan & Rekomendasi Prioritas (Action Plan)
        $decisions = $this->buildActionDecisions(
            $prediction,
            $optimization,
            $adaptive,
            $nextMonth,
            $safeSpendingCap,
            $dailySafeLimit,
            $nextSavingsTarget,
            $runwayMonths,
            $currentBalance
        );

        // 4. Simulasi Keputusan Pembelian Baru ("Beli Sekarang atau Tunda?")
        $purchaseSimulation = $this->simulatePurchaseDecision(
            $itemName,
            $itemCost,
            $itemPriority,
            $projectedFreeBuffer,
            $currentBalance,
            $avgMonthlyExpense,
            $nextSavingsTarget
        );

        return [
            'nextMonth' => $nextMonth,
            'score' => [
                'total' => $totalScore,
                'status' => $healthStatus,
                'pillars' => [
                    [
                        'label' => 'Rasio Tabungan',
                        'score' => $savingsScore,
                        'max' => 25,
                        'metric' => number_format($savingsRate, 1, ',', '.') . '% dari pemasukan',
                        'target' => 'Target sehat >= 25%',
                    ],
                    [
                        'label' => 'Disiplin Kategori',
                        'score' => $disciplineScore,
                        'max' => 25,
                        'metric' => "{$safeOrWarnCat}/{$totalCat} kategori terkendali",
                        'target' => 'Berdasarkan evaluasi ' . $adaptive['selectedMonthLabel'],
                    ],
                    [
                        'label' => 'Capaian Target Tabungan',
                        'score' => $goalScore,
                        'max' => 25,
                        'metric' => "{$achievedComplete}/" . count($completeSavingsItems) . ' bulan lengkap tercapai',
                        'target' => 'Konsistensi tabungan bulanan',
                    ],
                    [
                        'label' => 'Ketahanan Dana Darurat',
                        'score' => $runwayScore,
                        'max' => 25,
                        'metric' => number_format($runwayMonths, 1, ',', '.') . ' bulan pengeluaran',
                        'target' => 'Ideal minimal 3,0 bulan',
                    ],
                ],
            ],
            'kpis' => [
                'current_balance' => $currentBalance,
                'runway_months' => $runwayMonths,
                'predicted_income' => $predictedIncome,
                'predicted_expense' => $predictedExpense,
                'next_savings_target' => $nextSavingsTarget,
                'safe_spending_cap' => $safeSpendingCap,
                'daily_safe_limit' => $dailySafeLimit,
                'projected_free_buffer' => $projectedFreeBuffer,
                'best_method_label' => $prediction['metrics']['best_method_label'],
            ],
            'decisions' => $decisions,
            'purchaseSimulation' => $purchaseSimulation,
        ];
    }

    private function resolveHealthStatus(int $score): array
    {
        if ($score >= 80) {
            return [
                'label' => 'Sangat Sehat',
                'badge_class' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800/70',
                'summary' => 'Arus kas kuat dan dana cadangan aman. Fokus pertahankan disiplin dan alokasikan surplus ke tabungan produktif.',
            ];
        }

        if ($score >= 60) {
            return [
                'label' => 'Cukup Sehat (Perlu Optimasi)',
                'badge_class' => 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/60 dark:text-blue-300 dark:border-blue-800/70',
                'summary' => 'Kondisi kas positif dan memiliki cadangan, namun beberapa kategori pengeluaran masih melewati batas sehingga perlu dikendalikan.',
            ];
        }

        return [
            'label' => 'Perlu Pengendalian Ketat',
            'badge_class' => 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/60 dark:text-rose-300 dark:border-rose-800/70',
            'summary' => 'Pengeluaran mendekati atau melebihi kapasitas aman. Prioritaskan kebutuhan pokok dan tunda pengeluaran keinginan.',
        ];
    }

    private function buildActionDecisions(
        array $prediction,
        array $optimization,
        array $adaptive,
        array $nextMonth,
        int $safeSpendingCap,
        int $dailySafeLimit,
        int $nextSavingsTarget,
        float $runwayMonths,
        int $currentBalance
    ): array {
        $decisions = [];

        // Keputusan 1: Kunci tabungan di awal bulan & batas belanja harian
        $decisions[] = [
            'category' => 'Keputusan Arus Kas & Tabungan',
            'priority' => 'Prioritas 1',
            'priority_class' => 'bg-blue-600 text-white',
            'title' => 'Sisihkan ' . Format::rupiah($nextSavingsTarget) . ' di Awal ' . $nextMonth['label'],
            'detail' => 'Dengan prediksi pemasukan ' . Format::rupiah($prediction['nextForecast']['income_ma'])
                . ', batas aman total belanja bulan depan adalah ' . Format::rupiah($safeSpendingCap)
                . ' atau maksimal ' . Format::rupiah($dailySafeLimit) . ' per hari.',
            'source' => 'Hasil sintesis modul Optimasi & Prediksi (' . $prediction['metrics']['best_method_label'] . ')',
        ];

        // Keputusan 2: Kategori yang harus direm (dari Adaptif & Optimasi)
        $overCategories = array_values(array_filter(
            $adaptive['items'],
            fn (array $it) => $it['status']['key'] === 'melebihi'
        ));

        if (count($overCategories) > 0) {
            $names = implode(', ', array_column($overCategories, 'name'));
            $topOver = $overCategories[0];
            $decisions[] = [
                'category' => 'Keputusan Pengendalian Kategori',
                'priority' => 'Prioritas 2',
                'priority_class' => 'bg-amber-500 text-white',
                'title' => "Batasi Pengeluaran pada Kategori: {$names}",
                'detail' => "Pada evaluasi {$adaptive['selectedMonthLabel']}, {$topOver['name']} mencapai {$topOver['ratio']}% dari batas. "
                    . 'Gunakan plafon adaptif baru sebesar ' . Format::rupiah($topOver['next_limit']) . ' untuk bulan berikutnya.',
                'source' => 'Hasil deteksi modul Anggaran Adaptif',
            ];
        } else {
            $decisions[] = [
                'category' => 'Keputusan Pengendalian Kategori',
                'priority' => 'Terkendali',
                'priority_class' => 'bg-emerald-600 text-white',
                'title' => 'Pertahankan Porsi Anggaran Seluruh Kategori',
                'detail' => 'Tidak ada kategori yang melampaui batas anggaran pada periode evaluasi terakhir.',
                'source' => 'Hasil deteksi modul Anggaran Adaptif',
            ];
        }

        // Keputusan 3: Pemangkasan spesifik Jajan / Hiburan jika perlu hemat
        $leisureAlloc = collect($optimization['allocations'])->firstWhere('is_leisure', true);
        if ($leisureAlloc && $leisureAlloc['difference'] < 0) {
            $decisions[] = [
                'category' => 'Keputusan Efisiensi Gaya Hidup',
                'priority' => 'Prioritas 3',
                'priority_class' => 'bg-sky-600 text-white',
                'title' => 'Pangkas ' . $leisureAlloc['name'] . ' Sebesar ' . Format::rupiah(abs($leisureAlloc['difference'])),
                'detail' => 'Turunkan rata-rata belanja ' . $leisureAlloc['name'] . ' dari '
                    . Format::rupiah($leisureAlloc['current_avg']) . ' menjadi maksimal '
                    . Format::rupiah($leisureAlloc['suggested_limit']) . ' agar kebutuhan pokok (makan & transportasi) tidak terganggu.',
                'source' => 'Hasil alokasi prioritas modul Optimasi',
            ];
        }

        // Keputusan 4: Dana darurat & alokasi saldo kas
        if ($runwayMonths >= 3.0) {
            $decisions[] = [
                'category' => 'Keputusan Dana Darurat & Surplus',
                'priority' => 'Strategis',
                'priority_class' => 'bg-emerald-600 text-white',
                'title' => 'Dana Darurat Aman (' . number_format($runwayMonths, 1, ',', '.') . ' Bulan) — Siap Alokasi Produktif',
                'detail' => 'Saldo kas saat ini (' . Format::rupiah($currentBalance) . ') sudah melampaui standar minimal 3 bulan pengeluaran. Kelebihan dana dapat dialokasikan untuk tabungan berjangka, sertifikasi, atau kebutuhan kuliah.',
                'source' => 'Analisis rasio likuiditas kas (Dashboard BI)',
            ];
        } else {
            $decisions[] = [
                'category' => 'Keputusan Dana Darurat & Surplus',
                'priority' => 'Strategis',
                'priority_class' => 'bg-indigo-600 text-white',
                'title' => 'Fokus Penuhi Dana Darurat Minimal 3 Bulan Pengeluaran',
                'detail' => 'Ketahanan saldo saat ini setara ' . number_format($runwayMonths, 1, ',', '.')
                    . ' bulan pengeluaran. Prioritaskan seluruh sisa saldo bulanan ke rekening dana darurat hingga mencapai minimal 3 bulan.',
                'source' => 'Analisis rasio likuiditas kas (Dashboard BI)',
            ];
        }

        return $decisions;
    }

    private function simulatePurchaseDecision(
        ?string $itemName,
        ?int $itemCost,
        string $itemPriority,
        int $projectedFreeBuffer,
        int $currentBalance,
        int $avgMonthlyExpense,
        int $nextSavingsTarget
    ): array {
        $priority = in_array($itemPriority, ['needs', 'wants'], true) ? $itemPriority : 'wants';
        $defaultCost = $itemCost ?? 350000;
        $defaultName = filled($itemName) ? trim($itemName) : 'Pembelian Barang Baru';

        $emergencyReserve = $avgMonthlyExpense * 3;
        $excessCashAboveReserve = max(0, $currentBalance - $emergencyReserve);

        if ($defaultCost <= 0) {
            return [
                'item_name' => $defaultName,
                'item_cost' => 0,
                'priority' => $priority,
                'verdict' => 'Masukkan nominal rencana pembelian untuk melihat rekomendasi keputusan.',
                'status' => 'info',
                'badge' => 'Menunggu Input',
                'badge_class' => 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
                'reason' => '-',
            ];
        }

        // Kasus 1: Muat langsung dari sisa ruang anggaran bulan depan tanpa mengganggu target tabungan
        if ($projectedFreeBuffer >= $defaultCost) {
            return [
                'item_name' => $defaultName,
                'item_cost' => $defaultCost,
                'priority' => $priority,
                'status' => 'approved',
                'badge' => 'DIREKOMENDASIKAN (Beli Tunai)',
                'badge_class' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800/70',
                'verdict' => "Pembelian {$defaultName} aman dilakukan bulan depan tanpa mengganggu target tabungan.",
                'reason' => 'Masih tersedia estimasi ruang anggaran bebas sebesar ' . Format::rupiah($projectedFreeBuffer)
                    . ' setelah dikurangi prediksi pengeluaran dan target tabungan ' . Format::rupiah($nextSavingsTarget) . '.',
            ];
        }

        // Kasus 2: Kebutuhan Penting (Needs) dan masih ada cadangan kas di atas dana darurat 3 bulan
        if ($priority === 'needs' && $excessCashAboveReserve >= $defaultCost) {
            return [
                'item_name' => $defaultName,
                'item_cost' => $defaultCost,
                'priority' => $priority,
                'status' => 'conditional',
                'badge' => 'BOLEH DIBELI (Gunakan Surplus Kas)',
                'badge_class' => 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/60 dark:text-blue-300 dark:border-blue-800/70',
                'verdict' => "Karena bersifat kebutuhan penting, {$defaultName} dapat dibeli memakai kelebihan saldo kas.",
                'reason' => 'Saldo kas Anda memiliki kelebihan ' . Format::rupiah($excessCashAboveReserve)
                    . ' di atas batas dana darurat 3 bulan (' . Format::rupiah($emergencyReserve) . '), sehingga dana darurat utama tetap aman.',
            ];
        }

        // Kasus 3: Disarankan tunda & menabung bertahap agar tidak merusak target tabungan / dana darurat
        $monthlySavingSlice = max(100000, (int) round($nextSavingsTarget * 0.25));
        $monthsNeeded = max(1, (int) ceil($defaultCost / $monthlySavingSlice));

        return [
            'item_name' => $defaultName,
            'item_cost' => $defaultCost,
            'priority' => $priority,
            'status' => 'delayed',
            'badge' => 'TUNDA & TABUNG BERTAHAP',
            'badge_class' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-800/70',
            'verdict' => "Tunda pembelian {$defaultName} bulan ini agar target tabungan " . Format::rupiah($nextSavingsTarget) . ' tidak gagal.',
            'reason' => 'Nominal ' . Format::rupiah($defaultCost) . ' melebihi sisa ruang anggaran bebas bulan depan ('
                . Format::rupiah($projectedFreeBuffer) . '). Sisihkan sekitar '
                . Format::rupiah($monthlySavingSlice) . "/bulan selama {$monthsNeeded} bulan khusus untuk rencana ini.",
        ];
    }
}
