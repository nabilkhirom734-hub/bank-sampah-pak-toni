<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        // ── Set kg_per_unit untuk produk yang sudah ada ────────────────────
        // Rasio = berapa kg bahan baku untuk membuat 1 unit produk
        DB::table('products')->where('id', 1)->update(['kg_per_unit' => 0.8000]); // Paving Block: 0.8 kg/pls
        DB::table('products')->where('id', 2)->update(['kg_per_unit' => null]);   // Pupuk Kompos: satuan kg, tidak perlu konversi
        DB::table('products')->where('id', 3)->update(['kg_per_unit' => 0.3000]); // Tote Bag: 0.3 kg/pls
        DB::table('products')->where('id', 4)->update(['kg_per_unit' => 0.2000]); // Pot Tanaman Mini: 0.2 kg/pls
        DB::table('products')->where('id', 5)->update(['kg_per_unit' => 5.0000]); // Kursi Palet: 5 kg/pls

        // ── Tambah produk baru: Gantungan Kunci ─────────────────────────────
        DB::table('products')->insert([
            'name'        => 'Gantungan Kunci',
            'slug'        => Str::slug('Gantungan Kunci'),
            'description' => 'Gantungan kunci dari bahan daur ulang plastik, ringan dan kuat.',
            'unit'        => 'pcs',
            'price'       => 5000.00,
            'points_cost' => 0,
            'stock'       => 0.000,
            'is_active'   => true,
            'kg_per_unit' => 0.1500, // 150 gram bahan baku per gantungan kunci
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);
    }

    public function down(): void
    {
        // Hapus produk Gantungan Kunci
        DB::table('products')->where('slug', 'gantungan-kunci')->delete();

        // Reset kg_per_unit ke null
        DB::table('products')->whereIn('id', [1, 2, 3, 4, 5])->update(['kg_per_unit' => null]);
    }
};
