<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\PaymentMethod;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class TransactionCsvSeeder extends Seeder
{
    public function run(): void
    {
        $csvPath = database_path('data/transaksi.csv');

        if (! file_exists($csvPath)) {
            throw new RuntimeException("File CSV tidak ditemukan di: {$csvPath}");
        }

        $handle = fopen($csvPath, 'r');
        if ($handle === false) {
            throw new RuntimeException("Gagal membuka file CSV: {$csvPath}");
        }

        // Lewati baris header (baris pertama)
        fgetcsv($handle, 0, ',', '"', '\\');

        $importedCount = 0;
        $skippedCount = 0;
        $categories = [];
        $paymentMethods = [];

        DB::transaction(function () use (
            $handle,
            &$importedCount,
            &$skippedCount,
            &$categories,
            &$paymentMethods
        ) {
            // Kosongkan transaksi lama agar import ulang tidak menggandakan data
            Transaction::query()->delete();

            while (($row = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
                // Ambil hanya kolom A sampai F; abaikan kolom G ke kanan
                $rawDate = trim((string) ($row[0] ?? ''));
                $rawType = trim((string) ($row[1] ?? ''));
                $categoryName = trim((string) ($row[2] ?? ''));
                $methodName = trim((string) ($row[3] ?? ''));
                $description = trim((string) ($row[4] ?? ''));
                $rawAmount = trim((string) ($row[5] ?? ''));

                // Lewati baris kosong atau baris yang hanya berisi tanggal
                if ($rawDate === '' || $rawType === '' || $categoryName === '' || $methodName === '' || $rawAmount === '') {
                    $skippedCount++;
                    continue;
                }

                // Tipe Transaksi menentukan pemasukan/pengeluaran, bukan Kategori
                $type = match (mb_strtolower($rawType)) {
                    'pemasukan' => 'income',
                    'pengeluaran' => 'expense',
                    default => null,
                };

                if ($type === null) {
                    $skippedCount++;
                    continue;
                }

                // Titik pada Nominal adalah pemisah ribuan (17.500 -> 17500)
                $amount = (int) str_replace('.', '', $rawAmount);
                if ($amount <= 0) {
                    $skippedCount++;
                    continue;
                }

                $date = Carbon::createFromFormat('d/m/Y', $rawDate)->format('Y-m-d');

                if (! isset($categories[$categoryName])) {
                    $lowerName = mb_strtolower($categoryName);
                    $isFixed = str_contains($lowerName, 'tagihan')
                        || str_contains($lowerName, 'pulsa')
                        || str_contains($lowerName, 'cicilan')
                        || str_contains($lowerName, 'paylater');

                    $categories[$categoryName] = Category::firstOrCreate(
                        ['name' => $categoryName],
                        ['is_fixed' => $isFixed]
                    )->id;
                }

                if (! isset($paymentMethods[$methodName])) {
                    $paymentMethods[$methodName] = PaymentMethod::firstOrCreate(['name' => $methodName])->id;
                }

                Transaction::create([
                    'date' => $date,
                    'type' => $type,
                    'category_id' => $categories[$categoryName],
                    'payment_method_id' => $paymentMethods[$methodName],
                    'description' => $description !== '' ? $description : null,
                    'amount' => $amount,
                ]);

                $importedCount++;
            }
        });

        fclose($handle);

        $totalIncome = (int) Transaction::where('type', 'income')->sum('amount');
        $totalExpense = (int) Transaction::where('type', 'expense')->sum('amount');
        $balance = $totalIncome - $totalExpense;

        $formatRupiah = fn (int $value): string => ($value < 0 ? '-Rp ' : 'Rp ') . number_format(abs($value), 0, ',', '.');

        if ($this->command) {
            $this->command->info("Import selesai: {$importedCount} transaksi masuk, {$skippedCount} baris dilewati.");
            $this->command->table(
                ['Ringkasan', 'Nominal'],
                [
                    ['Total Pemasukan', $formatRupiah($totalIncome)],
                    ['Total Pengeluaran', $formatRupiah($totalExpense)],
                    ['Sisa Saldo', $formatRupiah($balance)],
                ]
            );
        }
    }
}
