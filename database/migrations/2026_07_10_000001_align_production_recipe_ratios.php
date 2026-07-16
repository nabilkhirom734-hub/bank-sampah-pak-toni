<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Menyelaraskan rasio konversi (kg_per_unit) dengan resep produksi (BOM):
 *
 *   - Paving Block     : 3 kg bahan → 1 pcs   (kg_per_unit = 3.0)
 *   - Gantungan Kunci  : 1 kg bahan → 20 pcs  (kg_per_unit = 1/20 = 0.05)
 *
 * Kursi (3 kg → 1 pcs) sudah bernilai 3.0 sehingga tidak diubah.
 *
 * Rasio dipakai form Pengolahan untuk menghitung jumlah produk:
 *   qty = floor(total_berat_kg / kg_per_unit)
 * sehingga 9 kg → 3 paving block dan 2 kg → 40 gantungan kunci.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('products')->where('name', 'Paving Block')->update(['kg_per_unit' => 3.0000]);
        DB::table('products')->where('name', 'Gantungan Kunci')->update(['kg_per_unit' => 0.0500]);
    }

    public function down(): void
    {
        // Kembalikan ke nilai sebelum penyelarasan.
        DB::table('products')->where('name', 'Paving Block')->update(['kg_per_unit' => 0.8000]);
        DB::table('products')->where('name', 'Gantungan Kunci')->update(['kg_per_unit' => 0.1500]);
    }
};
