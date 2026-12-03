<?php

namespace App\Http\Controllers;

use App\Services\AdaptiveBudgetService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdaptiveController extends Controller
{
    public function index(Request $request, AdaptiveBudgetService $adaptiveBudgetService): View
    {
        $selectedMonth = $request->string('month')->toString() ?: null;
        $evaluation = $adaptiveBudgetService->evaluate($selectedMonth);

        return view('pages.adaptive', $evaluation);
    }
}
