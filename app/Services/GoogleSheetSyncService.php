<?php

namespace App\Services;

use App\Models\Transaction;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class GoogleSheetSyncService
{
    public function isEnabled(): bool
    {
        return filled(config('services.google_sheets.webhook_url'));
    }

    public function appendTransaction(Transaction $transaction): bool
    {
        $webhookUrl = config('services.google_sheets.webhook_url');
        if (blank($webhookUrl)) {
            return false;
        }

        $transaction->loadMissing(['category', 'paymentMethod']);

        $payload = [
            'date' => $transaction->date->format('d/m/Y'),
            'type' => $transaction->type === 'income' ? 'Pemasukan' : 'Pengeluaran',
            'category' => $transaction->category->name,
            'payment_method' => $transaction->paymentMethod->name,
            'description' => $transaction->description ?? '',
            'amount' => number_format($transaction->amount, 0, ',', '.'),
        ];

        try {
            $response = Http::timeout(6)->post($webhookUrl, $payload);

            return $response->successful();
        } catch (Throwable $e) {
            Log::warning('Gagal sinkronisasi transaksi ke Google Sheets: ' . $e->getMessage());

            return false;
        }
    }
}
