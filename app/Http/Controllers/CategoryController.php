<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        $categories = Category::withCount('transactions')
            ->orderByDesc('is_fixed')
            ->orderBy('name')
            ->get();

        return view('pages.categories', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:categories,name'],
            'is_fixed' => ['nullable', 'boolean'],
            'fixed_amount' => ['nullable', 'integer', 'min:0'],
        ], [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.unique' => 'Nama kategori sudah ada.',
            'fixed_amount.integer' => 'Nominal biaya tetap harus berupa angka.',
            'fixed_amount.min' => 'Nominal biaya tetap minimal Rp 0.',
        ]);

        $isFixed = (bool) ($validated['is_fixed'] ?? false);
        $fixedAmount = $isFixed && isset($validated['fixed_amount']) && (int) $validated['fixed_amount'] > 0
            ? (int) $validated['fixed_amount']
            : null;

        Category::create([
            'name' => $validated['name'],
            'is_fixed' => $isFixed,
            'fixed_amount' => $fixedAmount,
        ]);

        return redirect()
            ->route('categories.index')
            ->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:categories,name,' . $category->id],
            'is_fixed' => ['nullable', 'boolean'],
            'fixed_amount' => ['nullable', 'integer', 'min:0'],
        ], [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.unique' => 'Nama kategori sudah ada.',
            'fixed_amount.integer' => 'Nominal biaya tetap harus berupa angka.',
            'fixed_amount.min' => 'Nominal biaya tetap minimal Rp 0.',
        ]);

        $isFixed = (bool) ($validated['is_fixed'] ?? false);
        $fixedAmount = $isFixed && isset($validated['fixed_amount']) && (int) $validated['fixed_amount'] > 0
            ? (int) $validated['fixed_amount']
            : null;

        $category->update([
            'name' => $validated['name'],
            'is_fixed' => $isFixed,
            'fixed_amount' => $fixedAmount,
        ]);

        return redirect()
            ->route('categories.index')
            ->with('success', 'Kategori berhasil diperbarui.');
    }
}
