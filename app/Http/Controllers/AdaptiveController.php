<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Services\AdaptiveBudgetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdaptiveController extends Controller
{
    public function index(Request $request, AdaptiveBudgetService $adaptiveBudgetService): View
    {
        $selectedMonth = $request->string('month')->toString() ?: null;

        $requestedInitialLimit = $request->filled('batas_pengeluaran')
            ? max(0, (int) preg_replace('/[^0-9]/', '', (string) $request->input('batas_pengeluaran')))
            : null;

        $unexpectedExpense = $request->filled('pengeluaran_tak_terduga')
            ? max(0, (int) preg_replace('/[^0-9]/', '', (string) $request->input('pengeluaran_tak_terduga')))
            : 0;

        $unexpectedNote = $request->string('keterangan_tak_terduga')->toString() ?: null;

        $rebudgeting = $adaptiveBudgetService->rebudget(
            $requestedInitialLimit,
            $unexpectedExpense,
            $unexpectedNote
        );

        $evaluation = $adaptiveBudgetService->evaluate($selectedMonth);

        return view('pages.adaptive', array_merge($evaluation, [
            'rebudgeting' => $rebudgeting,
        ]));
    }

    public function applyRebudget(Request $request, AdaptiveBudgetService $adaptiveBudgetService): RedirectResponse
    {
        $validated = $request->validate([
            'batas_pengeluaran' => ['required', 'integer', 'min:0'],
            'pengeluaran_tak_terduga' => ['required', 'integer', 'min:0'],
            'keterangan_tak_terduga' => ['nullable', 'string', 'max:255'],
        ]);

        $rebudgeting = $adaptiveBudgetService->rebudget(
            (int) $validated['batas_pengeluaran'],
            (int) $validated['pengeluaran_tak_terduga'],
            $validated['keterangan_tak_terduga'] ?? null
        );

        if (! $rebudgeting['isFeasible'] || empty($rebudgeting['allItems'])) {
            return redirect()
                ->route('analytics.adaptive', [
                    'batas_pengeluaran' => $validated['batas_pengeluaran'],
                    'pengeluaran_tak_terduga' => $validated['pengeluaran_tak_terduga'],
                    'keterangan_tak_terduga' => $validated['keterangan_tak_terduga'] ?? '',
                ])
                ->with('error', 'Hasil re-budgeting belum realistis karena sisa dana tidak cukup menutup Biaya Tetap.');
        }

        $targetMonth = $rebudgeting['nextMonth']['month'];
        foreach ($rebudgeting['allItems'] as $item) {
            Budget::updateOrCreate(
                [
                    'category_id' => $item['category_id'],
                    'month' => $targetMonth,
                ],
                [
                    'limit_amount' => $item['rebudgeted_limit'],
                ]
            );
        }

        return redirect()
            ->route('analytics.adaptive', [
                'batas_pengeluaran' => $validated['batas_pengeluaran'],
                'pengeluaran_tak_terduga' => $validated['pengeluaran_tak_terduga'],
                'keterangan_tak_terduga' => $validated['keterangan_tak_terduga'] ?? '',
            ])
            ->with('success', "Hasil re-budgeting Adaptability berhasil disimpan ke anggaran {$rebudgeting['nextMonth']['label']}.");
    }
}
