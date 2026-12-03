<?php

namespace Database\Seeders;

use App\Models\PaymentMethod;
use Illuminate\Database\Seeder;

class PaymentMethodSeeder extends Seeder
{
    public function run(): void
    {
        $methods = [
            'CASH',
            'QRIS BNI',
            'Mbanking BNI',
        ];

        foreach ($methods as $name) {
            PaymentMethod::firstOrCreate(['name' => $name]);
        }
    }
}
