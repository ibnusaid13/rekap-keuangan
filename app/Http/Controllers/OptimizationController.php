<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Services\OptimizationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OptimizationController extends Controller
{
    public function index(Request $request, OptimizationService $optimizationService): View
    {
        $targetSavings = $request->filled('target_tabungan')
            ? max(0, (int) preg_replace('/[^0-9]/', '', (string) $request->input('target_tabungan')))
            : null;

        $simulation = $optimizationService->simulate($targetSavings);

        return view('pages.optimization', $simulation);
    }

    public function applyBudgets(Request $request, OptimizationService $optimizationService): RedirectResponse
    {
        $validated = $request->validate([
            'target_tabungan' => ['required', 'integer', 'min:0'],
        ]);

        $simulation = $optimizationService->simulate((int) $validated['target_tabungan']);

        if (! $simulation['isFeasible'] || empty($simulation['allocations'])) {
            return redirect()
                ->route('analytics.optimization', ['target_tabungan' => $validated['target_tabungan']])
                ->with('error', 'Target tabungan belum realistis untuk diterapkan ke anggaran.');
        }

        $targetMonth = $simulation['nextMonth']['month'];
        foreach ($simulation['allocations'] as $item) {
            Budget::updateOrCreate(
                [
                    'category_id' => $item['category_id'],
                    'month' => $targetMonth,
                ],
                [
                    'limit_amount' => $item['suggested_limit'],
                ]
            );
        }

        return redirect()
            ->route('analytics.optimization', ['target_tabungan' => $validated['target_tabungan']])
            ->with('success', "Saran batas pengeluaran berhasil disimpan untuk {$simulation['nextMonth']['label']}.");
    }
}
