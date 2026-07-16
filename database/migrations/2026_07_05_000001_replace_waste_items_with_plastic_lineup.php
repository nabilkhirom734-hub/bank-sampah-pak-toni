<?php

declare(strict_types=1);

use App\Models\WasteCategory;
use App\Models\WasteItem;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Kode 10 jenis plastik yang jadi satu-satunya pilihan aktif di dropdown
     * Sedekah/Nabung/Pengolahan setelah migrasi ini.
     */
    private const NEW_CODES = [
        'PET', 'PVC', 'EPS', 'MULTILAYER', 'LDPE', 'HDPE', 'FILM', 'PP', 'MIXED', 'CACAHAN',
    ];

    public function up(): void
    {
        // Idempotent: cari kategori "Plastik" yang sudah ada (code_prefix PL dari
        // WasteCategorySeeder), atau buat kalau memang belum ada sama sekali.
        $category = WasteCategory::query()->firstOrCreate(
            ['code_prefix' => 'PL'],
            [
                'name' => 'Plastik',
                'slug' => Str::slug('Plastik'),
                'description' => 'PET, kresek, galon, jenis plastik lain.',
                'is_active' => true,
            ],
        );

        // Nonaktifkan (BUKAN hapus) semua waste_items aktif lama yang kodenya
        // di luar 10 kode baru, supaya riwayat transaksi lama yang mereferensikan
        // item lama via foreign key tetap utuh. Item cukup hilang dari dropdown.
        WasteItem::query()
            ->where('is_active', true)
            ->whereNotIn('code', self::NEW_CODES)
            ->update(['is_active' => false]);

        $newItems = [
            ['code' => 'PET', 'name' => 'PET'],
            ['code' => 'PVC', 'name' => 'PVC'],
            ['code' => 'EPS', 'name' => 'Styrofoam (EPS)'],
            ['code' => 'MULTILAYER', 'name' => 'Plastik Multilayer'],
            ['code' => 'LDPE', 'name' => 'Plastik Kresek (LDPE)'],
            ['code' => 'HDPE', 'name' => 'HDPE (High Density Polyethylene)'],
            ['code' => 'FILM', 'name' => 'Plastik Film'],
            ['code' => 'PP', 'name' => 'PP (Polypropylene)'],
            ['code' => 'MIXED', 'name' => 'Plastik Campuran (Mixed Plastic)'],
            ['code' => 'CACAHAN', 'name' => 'Sisa Cacahan Plastik Produksi'],
        ];

        foreach ($newItems as $row) {
            // updateOrCreate by code: aman dijalankan berkali-kali, dan tetap benar
            // kalau salah satu kode ini kebetulan sudah pernah ada (mis. PL lama).
            WasteItem::query()->updateOrCreate(
                ['code' => $row['code']],
                [
                    'waste_category_id' => $category->id,
                    'name' => $row['name'],
                    'slug' => Str::slug($row['name'].'-'.$row['code']),
                    'unit' => 'kg',
                    // Harga beli riil belum diketahui — placeholder 0, admin isi manual
                    // lewat menu "Barang Sampah" setelah migrasi ini jalan.
                    'price_per_unit' => 0,
                    'is_active' => true,
                ],
            );
        }
    }

    public function down(): void
    {
        // Best-effort reversal: nonaktifkan 10 item baru, aktifkan lagi semua yang lama.
        WasteItem::query()->whereIn('code', self::NEW_CODES)->update(['is_active' => false]);
        WasteItem::query()->whereNotIn('code', self::NEW_CODES)->update(['is_active' => true]);
    }
};
