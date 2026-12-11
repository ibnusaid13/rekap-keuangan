<?php

use App\Http\Controllers\AdaptiveController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DecisionSupportController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OptimizationController;
use App\Http\Controllers\PredictionController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;

// Halaman Publik (Read-Only)
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/dashboard/data', [DashboardController::class, 'data'])->name('dashboard.data');
Route::get('/transaksi', [TransactionController::class, 'index'])->name('transactions.index');
Route::get('/kategori', [CategoryController::class, 'index'])->name('categories.index');
Route::get('/analisis/prediksi', [PredictionController::class, 'index'])->name('analytics.prediction');
Route::get('/analisis/optimasi', [OptimizationController::class, 'index'])->name('analytics.optimization');
Route::get('/analisis/adaptif', [AdaptiveController::class, 'index'])->name('analytics.adaptive');
Route::get('/analisis/keputusan', [DecisionSupportController::class, 'index'])->name('analytics.decision');

// Autentikasi Pemilik
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('login.submit');
});

// Aksi Khusus Pemilik (Wajib Login)
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::post('/transaksi', [TransactionController::class, 'store'])->name('transactions.store');
    Route::put('/transaksi/{transaction}', [TransactionController::class, 'update'])->name('transactions.update');
    Route::delete('/transaksi/{transaction}', [TransactionController::class, 'destroy'])->name('transactions.destroy');

    Route::post('/kategori', [CategoryController::class, 'store'])->name('categories.store');
    Route::put('/kategori/{category}', [CategoryController::class, 'update'])->name('categories.update');

    Route::post('/analisis/optimasi/terapkan', [OptimizationController::class, 'applyBudgets'])->name('analytics.optimization.apply');
    Route::post('/analisis/optimasi/target-bulanan', [OptimizationController::class, 'saveMonthlyTarget'])->name('analytics.optimization.monthly-target');
    Route::post('/analisis/adaptif/terapkan', [AdaptiveController::class, 'applyRebudget'])->name('analytics.adaptive.apply');

    Route::get('/migrate-db', [AuthController::class, 'migrateDb'])->name('system.migrate');
});
