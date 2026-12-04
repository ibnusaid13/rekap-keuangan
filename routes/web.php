<?php

use App\Http\Controllers\AdaptiveController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OptimizationController;
use App\Http\Controllers\PredictionController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/dashboard/data', [DashboardController::class, 'data'])->name('dashboard.data');

Route::get('/transaksi', [TransactionController::class, 'index'])->name('transactions.index');
Route::post('/transaksi', [TransactionController::class, 'store'])->name('transactions.store');
Route::put('/transaksi/{transaction}', [TransactionController::class, 'update'])->name('transactions.update');
Route::delete('/transaksi/{transaction}', [TransactionController::class, 'destroy'])->name('transactions.destroy');

Route::get('/kategori', [CategoryController::class, 'index'])->name('categories.index');
Route::post('/kategori', [CategoryController::class, 'store'])->name('categories.store');
Route::put('/kategori/{category}', [CategoryController::class, 'update'])->name('categories.update');

Route::get('/analisis/prediksi', [PredictionController::class, 'index'])->name('analytics.prediction');

Route::get('/analisis/optimasi', [OptimizationController::class, 'index'])->name('analytics.optimization');
Route::post('/analisis/optimasi/terapkan', [OptimizationController::class, 'applyBudgets'])->name('analytics.optimization.apply');
Route::post('/analisis/optimasi/target-bulanan', [OptimizationController::class, 'saveMonthlyTarget'])->name('analytics.optimization.monthly-target');

Route::get('/analisis/adaptif', [AdaptiveController::class, 'index'])->name('analytics.adaptive');
