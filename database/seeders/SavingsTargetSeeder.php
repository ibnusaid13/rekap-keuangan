<?php

namespace Database\Seeders;

use App\Models\SavingsTarget;
use Illuminate\Database\Seeder;

class SavingsTargetSeeder extends Seeder
{
    public function run(): void
    {
        $targets = [
            ['month' => '2026-07', 'target_amount' => 1500000, 'notes' => 'Target awal semester'],
            ['month' => '2026-08', 'target_amount' => 1200000, 'notes' => 'Target rutin bulanan'],
            ['month' => '2026-09', 'target_amount' => 1200000, 'notes' => 'Target rutin bulanan'],
            ['month' => '2026-10', 'target_amount' => 1200000, 'notes' => 'Target rutin bulanan'],
            ['month' => '2026-11', 'target_amount' => 1500000, 'notes' => 'Target peningkatan tabungan'],
            ['month' => '2026-12', 'target_amount' => 1500000, 'notes' => 'Target akhir tahun'],
        ];

        foreach ($targets as $item) {
            SavingsTarget::firstOrCreate(
                ['month' => $item['month']],
                [
                    'target_amount' => $item['target_amount'],
                    'notes' => $item['notes'],
                ]
            );
        }
    }
}
