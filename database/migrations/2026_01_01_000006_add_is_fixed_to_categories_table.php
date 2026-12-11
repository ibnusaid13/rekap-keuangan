<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->boolean('is_fixed')->default(false)->after('name');
            $table->unsignedBigInteger('fixed_amount')->nullable()->after('is_fixed');
        });

        // Tandai otomatis kategori yang sifatnya tagihan/cicilan tetap sebagai Biaya Tetap (Fixed Cost)
        $fixedKeywords = ['tagihan', 'pulsa', 'cicilan', 'paylater', 'kos', 'sewa', 'listrik', 'internet', 'wifi', 'spp', 'ukt'];
        $categories = DB::table('categories')->get();

        foreach ($categories as $category) {
            $lower = mb_strtolower((string) $category->name);
            foreach ($fixedKeywords as $keyword) {
                if (str_contains($lower, $keyword)) {
                    DB::table('categories')
                        ->where('id', $category->id)
                        ->update(['is_fixed' => true]);
                    break;
                }
            }
        }
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn(['is_fixed', 'fixed_amount']);
        });
    }
};
