<?php

declare(strict_types=1);

use App\Models\Product;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // Berapa kg bahan baku (total input pengolahan) dibutuhkan untuk
            // menghasilkan 1 unit produk ini. Nullable: banyak produk (mis. hasil
            // olahan non-plastik atau yang belum diketahui rasionya) tidak wajib diisi.
            $table->decimal('kg_per_unit', 10, 4)->nullable()->after('points_cost');
        });

        // Auto-isi rasio untuk produk yang SUDAH ADA (match exact by name).
        // Sengaja tidak membuat produk baru di sini — kalau nama produk belum
        // ada di database user, baris ini cuma tidak melakukan apa-apa (aman).
        $defaults = [
            'Paving Block' => 3,
            'Gantungan Kunci' => 0.025,
            'Kursi Palet' => 3,
        ];

        foreach ($defaults as $name => $ratio) {
            Product::query()->where('name', $name)->update(['kg_per_unit' => $ratio]);
        }
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('kg_per_unit');
        });
    }
};
