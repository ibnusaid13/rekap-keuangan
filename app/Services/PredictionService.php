<?php

namespace App\Services;

use App\Models\Transaction;
use App\Support\Format;
use Carbon\Carbon;

class PredictionService
{
    /**
     * Ambil total pemasukan dan pengeluaran per bulan beserta status kelengkapan data.
     * Bulan berjalan dan bulan setelahnya ditandai belum lengkap.
     */
    public function getMonthlyTotals(): array
    {
        $currentMonth = now()->format('Y-m');

        return Transaction::query()
            ->selectRaw("DATE_FORMAT(date, '%Y-%m') as month_key")
            ->selectRaw("SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) as total_income")
            ->selectRaw("SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) as total_expense")
            ->groupBy('month_key')
            ->orderBy('month_key')
            ->get()
            ->map(fn ($row) => [
                'month' => $row->month_key,
                'label' => Format::monthLabel($row->month_key),
                'short_label' => Format::shortMonthLabel($row->month_key),
                'income' => (int) $row->total_income,
                'expense' => (int) $row->total_expense,
                'is_complete' => $row->month_key < $currentMonth,
            ])
            ->values()
            ->all();
    }

    /**
     * Hitung prediksi Regresi Linear (y = a + bx) dari deret angka y (x = 1..n)
     * untuk memprediksi x berikutnya (n + 1).
     */
    public function calculateLinearRegression(array $values): array
    {
        $n = count($values);
        if ($n === 0) {
            return [
                'n' => 0,
                'sum_x' => 0,
                'sum_y' => 0,
                'mean_x' => 0.0,
                'mean_y' => 0.0,
                'a' => 0.0,
                'b' => 0.0,
                'next_x' => 1,
                'prediction' => 0,
            ];
        }

        if ($n === 1) {
            $y = (float) $values[0];

            return [
                'n' => 1,
                'sum_x' => 1,
                'sum_y' => $y,
                'mean_x' => 1.0,
                'mean_y' => $y,
                'a' => $y,
                'b' => 0.0,
                'next_x' => 2,
                'prediction' => (int) round($y),
            ];
        }

        $sumX = 0.0;
        $sumY = 0.0;
        foreach ($values as $index => $y) {
            $sumX += ($index + 1);
            $sumY += (float) $y;
        }

        $meanX = $sumX / $n;
        $meanY = $sumY / $n;

        $numerator = 0.0;
        $denominator = 0.0;
        foreach ($values as $index => $y) {
            $dx = ($index + 1) - $meanX;
            $dy = (float) $y - $meanY;
            $numerator += $dx * $dy;
            $denominator += $dx * $dx;
        }

        $b = $denominator > 0 ? ($numerator / $denominator) : 0.0;
        $a = $meanY - ($b * $meanX);
        $nextX = $n + 1;
        $prediction = max(0, (int) round($a + ($b * $nextX)));

        return [
            'n' => $n,
            'sum_x' => (int) $sumX,
            'sum_y' => (int) round($sumY),
            'mean_x' => $meanX,
            'mean_y' => $meanY,
            'a' => $a,
            'b' => $b,
            'next_x' => $nextX,
            'prediction' => $prediction,
        ];
    }

    /**
     * Hitung rata-rata 3 bulan terakhir (Moving Average 3 bulan).
     */
    public function calculateMovingAverage(array $values, int $window = 3): int
    {
        if (count($values) === 0) {
            return 0;
        }

        $slice = array_slice($values, -$window);

        return (int) round(array_sum($slice) / count($slice));
    }

    /**
     * Jalankan analisis lengkap prediksi pengeluaran, backtest, MAE, MAPE, dan langkah hitung.
     */
    public function analyze(): array
    {
        $allMonths = $this->getMonthlyTotals();
        $completeMonths = array_values(array_filter($allMonths, fn (array $m) => $m['is_complete']));

        $completeExpenses = array_column($completeMonths, 'expense');
        $completeIncomes = array_column($completeMonths, 'income');

        // Evaluasi kedua metode pada bulan yang sama (mulai bulan ke-4 lengkap, memakai data sebelumnya saja)
        $evaluations = [];
        $linearAbsErrors = [];
        $linearPctErrors = [];
        $maAbsErrors = [];
        $maPctErrors = [];

        $totalComplete = count($completeMonths);
        for ($i = 3; $i < $totalComplete; $i++) {
            $historyExpenses = array_slice($completeExpenses, 0, $i);
            $actual = $completeMonths[$i]['expense'];

            $lr = $this->calculateLinearRegression($historyExpenses);
            $lrPred = $lr['prediction'];
            $lrError = abs($actual - $lrPred);
            $lrApe = $actual > 0 ? ($lrError / $actual) * 100 : 0.0;

            $maPred = $this->calculateMovingAverage($historyExpenses, 3);
            $maError = abs($actual - $maPred);
            $maApe = $actual > 0 ? ($maError / $actual) * 100 : 0.0;

            $linearAbsErrors[] = $lrError;
            $linearPctErrors[] = $lrApe;
            $maAbsErrors[] = $maError;
            $maPctErrors[] = $maApe;

            $evaluations[] = [
                'month' => $completeMonths[$i]['month'],
                'label' => $completeMonths[$i]['label'],
                'short_label' => $completeMonths[$i]['short_label'],
                'actual' => $actual,
                'linear_pred' => $lrPred,
                'linear_error' => $lrError,
                'linear_ape' => round($lrApe, 2),
                'ma_pred' => $maPred,
                'ma_error' => $maError,
                'ma_ape' => round($maApe, 2),
            ];
        }

        $evalCount = count($evaluations);
        $linearMae = $evalCount > 0 ? (int) round(array_sum($linearAbsErrors) / $evalCount) : 0;
        $linearMape = $evalCount > 0 ? round(array_sum($linearPctErrors) / $evalCount, 2) : 0.0;
        $maMae = $evalCount > 0 ? (int) round(array_sum($maAbsErrors) / $evalCount) : 0;
        $maMape = $evalCount > 0 ? round(array_sum($maPctErrors) / $evalCount, 2) : 0.0;

        $bestMethod = ($maMape <= $linearMape) ? 'moving_average' : 'linear_regression';
        $bestMethodLabel = $bestMethod === 'moving_average' ? 'Moving Average 3 Bulan' : 'Regresi Linear';

        // Tentukan bulan target prediksi (bulan setelah bulan lengkap terakhir)
        $lastCompleteYm = $totalComplete > 0
            ? $completeMonths[$totalComplete - 1]['month']
            : now()->format('Y-m');
        $nextMonthYm = Carbon::createFromFormat('Y-m', $lastCompleteYm)->addMonth()->format('Y-m');
        $nextMonth = [
            'month' => $nextMonthYm,
            'label' => Format::monthLabel($nextMonthYm),
            'short_label' => Format::shortMonthLabel($nextMonthYm),
        ];

        // Prediksi pengeluaran bulan berikutnya memakai seluruh bulan lengkap
        $linearFinal = $this->calculateLinearRegression($completeExpenses);
        $maFinal = $this->calculateMovingAverage($completeExpenses, 3);
        $maWindowMonths = array_slice($completeMonths, -3);

        // Prediksi pemasukan (Moving Average 3 bulan) untuk dipakai modul Optimasi
        $incomeMa = $this->calculateMovingAverage($completeIncomes, 3);

        $recommendedExpense = $bestMethod === 'moving_average'
            ? $maFinal
            : $linearFinal['prediction'];

        // Siapkan data grafik perbandingan aktual vs prediksi
        $evalByMonth = [];
        foreach ($evaluations as $ev) {
            $evalByMonth[$ev['month']] = $ev;
        }

        $chartLabels = [];
        $chartActual = [];
        $chartLinear = [];
        $chartMa = [];

        foreach ($completeMonths as $m) {
            $chartLabels[] = $m['short_label'];
            $chartActual[] = $m['expense'];
            $chartLinear[] = $evalByMonth[$m['month']]['linear_pred'] ?? null;
            $chartMa[] = $evalByMonth[$m['month']]['ma_pred'] ?? null;
        }

        $chartLabels[] = $nextMonth['short_label'] . ' (Prediksi)';
        $chartActual[] = null;
        $chartLinear[] = $linearFinal['prediction'];
        $chartMa[] = $maFinal;

        return [
            'allMonths' => $allMonths,
            'completeMonths' => $completeMonths,
            'nextMonth' => $nextMonth,
            'evaluations' => $evaluations,
            'metrics' => [
                'linear' => [
                    'mae' => $linearMae,
                    'mape' => $linearMape,
                ],
                'moving_average' => [
                    'mae' => $maMae,
                    'mape' => $maMape,
                ],
                'best_method' => $bestMethod,
                'best_method_label' => $bestMethodLabel,
            ],
            'nextForecast' => [
                'linear' => $linearFinal['prediction'],
                'moving_average' => $maFinal,
                'recommended' => $recommendedExpense,
                'income_ma' => $incomeMa,
            ],
            'calculationSteps' => [
                'linear' => $linearFinal,
                'moving_average' => [
                    'window_months' => $maWindowMonths,
                    'sum' => array_sum(array_column($maWindowMonths, 'expense')),
                    'average' => $maFinal,
                ],
            ],
            'chart' => [
                'labels' => $chartLabels,
                'actual' => $chartActual,
                'linear' => $chartLinear,
                'moving_average' => $chartMa,
            ],
        ];
    }
}
