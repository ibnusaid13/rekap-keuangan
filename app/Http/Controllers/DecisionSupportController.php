<?php

namespace App\Http\Controllers;

use App\Services\DecisionSupportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DecisionSupportController extends Controller
{
    public function index(Request $request, DecisionSupportService $decisionSupportService): View
    {
        $itemName = $request->string('item_name')->toString() ?: null;
        $itemCost = $request->filled('item_cost')
            ? max(0, (int) preg_replace('/[^0-9]/', '', (string) $request->input('item_cost')))
            : null;
        $itemPriority = $request->string('item_priority', 'wants')->toString();

        $result = $decisionSupportService->analyze($itemName, $itemCost, $itemPriority);

        return view('pages.decision-support', $result);
    }
}
