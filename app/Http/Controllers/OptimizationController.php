<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Models\SavingsTarget;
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

        SavingsTarget::updateOrCreate(
            ['month' => $targetMonth],
            ['target_amount' => (int) $validated['target_tabungan']]
        );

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

    public function saveMonthlyTarget(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'month' => ['required', 'date_format:Y-m'],
            'target_amount' => ['required', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [
            'month.required' => 'Bulan wajib dipilih.',
            'month.date_format' => 'Format bulan harus YYYY-MM.',
            'target_amount.required' => 'Target tabungan wajib diisi.',
            'target_amount.min' => 'Target tabungan minimal Rp 0.',
        ]);

        SavingsTarget::updateOrCreate(
            ['month' => $validated['month']],
            [
                'target_amount' => $validated['target_amount'],
                'notes' => $validated['notes'] ?? null,
            ]
        );

        return redirect()
            ->route('analytics.optimization')
            ->with('success', 'Target tabungan bulanan berhasil disimpan.');
    }
}
