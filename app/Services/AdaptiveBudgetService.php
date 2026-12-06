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
        private readonly PredictionService $predictionService
    ) {}

    /**
     * Hitung evaluasi anggaran adaptif pada bulan terpilih:
     * - Hitung ulang error prediksi otomatis setiap ada data baru
     * - Bandingkan realisasi bulan terpilih terhadap batasnya (Aman/Waspada/Melebihi)
     * - Hitung & simpan batas bulan berikutnya menyesuaikan realisasi bulan ini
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

        // Bulan yang bisa dievaluasi (minimal bulan kedua, atau bulan terakhir jika baru 1 bulan)
        $evaluableMonths = count($allMonths) > 1 ? array_slice($allMonths, 1) : $allMonths;
        $evaluableKeys = array_column($evaluableMonths, 'month');

        // Default ke bulan lengkap terakhir agar contoh evaluasi penuh 1 bulan langsung terlihat
        $completeMonths = $prediction['completeMonths'];
        $defaultMonth = count($completeMonths) > 1
            ? $completeMonths[count($completeMonths) - 1]['month']
            : $evaluableKeys[count($evaluableKeys) - 1];

        $selectedMonth = ($requestedMonth && in_array($requestedMonth, $monthKeys, true))
            ? $requestedMonth
            : $defaultMonth;

        $nextMonthYm = Carbon::createFromFormat('Y-m', $selectedMonth)->addMonth()->format('Y-m');
        $priorMonths = array_values(array_filter($monthKeys, fn (string $m) => $m < $selectedMonth));

        // Ambil seluruh kategori pengeluaran yang pernah dipakai
        $expenseCategories = Category::query()
            ->whereHas('transactions', fn ($q) => $q->where('type', 'expense'))
            ->orderBy('name')
            ->get();

        // Realisasi pengeluaran bulan terpilih per kategori
        $actualsByCat = Transaction::query()
            ->selectRaw('category_id, SUM(amount) as total')
            ->where('type', 'expense')
            ->whereRaw("DATE_FORMAT(date, '%Y-%m') = ?", [$selectedMonth])
            ->groupBy('category_id')
            ->pluck('total', 'category_id');

        // Rata-rata historis bulan-bulan sebelum bulan terpilih
        $priorAverages = $this->getPriorAverages($priorMonths);

        // Batas yang sudah tersimpan di tabel budgets untuk bulan terpilih (jika ada)
        $storedBudgets = Budget::where('month', $selectedMonth)
            ->pluck('limit_amount', 'category_id');

        $items = [];
        $summaryCounts = ['aman' => 0, 'waspada' => 0, 'melebihi' => 0];

        foreach ($expenseCategories as $cat) {
            $actual = (int) ($actualsByCat[$cat->id] ?? 0);
            $priorAvg = (int) ($priorAverages[$cat->id] ?? $actual);

            // Batas bulan terpilih: gunakan data budgets jika ada, atau rata-rata bulan sebelumnya
            $currentLimit = (int) ($storedBudgets[$cat->id] ?? $priorAvg);

            if ($currentLimit <= 0 && $actual > 0) {
                $currentLimit = $actual;
            }

            $ratio = $currentLimit > 0 ? ($actual / $currentLimit) * 100 : 0.0;
            $status = $this->determineStatus($ratio);
            $summaryCounts[$status['key']]++;

            // Aturan adaptif bulan berikutnya: 50% batas sebelumnya + 50% realisasi bulan ini
            // (dibulatkan ke Rp 1.000 terdekat agar rapi)
            $nextLimitRaw = ($currentLimit * 0.5) + ($actual * 0.5);
            $nextLimit = max(0, (int) (round($nextLimitRaw / 1000) * 1000));

            // Simpan ke tabel budgets untuk bulan berikutnya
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
                'current_limit' => $currentLimit,
                'actual' => $actual,
                'ratio' => round($ratio, 1),
                'status' => $status,
                'next_limit' => $nextLimit,
                'limit_delta' => $nextLimit - $currentLimit,
                'advice' => $this->buildAdvice($cat->name, $actual, $currentLimit, $ratio, $status['key']),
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
