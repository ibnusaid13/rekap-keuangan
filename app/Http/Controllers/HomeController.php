<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Transaction;
use App\Support\Format;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $totalTransactions = Transaction::count();
        $totalCategories = Category::count();
        $totalIncome = (int) Transaction::where('type', 'income')->sum('amount');
        $totalExpense = (int) Transaction::where('type', 'expense')->sum('amount');

        return view('pages.home', [
            'totalTransactions' => $totalTransactions,
            'totalCategories' => $totalCategories,
            'balanceFormatted' => Format::rupiah($totalIncome - $totalExpense),
        ]);
    }
}
