<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Poin formula (legacy fallback)
    |--------------------------------------------------------------------------
    |
    | Rumus konversi dari nilai transaksi (Rupiah) menjadi poin bagi member.
    | Saat ini diabaikan — aturan aktif diambil dari tabel point_rules.
    |
    */
    'points_per_rupiah' => env('POINTS_PER_RUPIAH', 0.001),

    /*
    |--------------------------------------------------------------------------
    | Kontak Admin (WhatsApp)
    |--------------------------------------------------------------------------
    |
    | Nomor WA admin untuk tombol "Hubungi Admin" di halaman merchandise.
    | Format E.164 tanpa tanda + (contoh 6281234567890). Override via env
    | ADMIN_WHATSAPP_NUMBER.
    |
    */
    'admin_whatsapp' => env('ADMIN_WHATSAPP_NUMBER', '6281234567890'),

    /*
    |--------------------------------------------------------------------------
    | Lokasi Asal Pengiriman (Raja Ongkir)
    |--------------------------------------------------------------------------
    |
    | Subdistrict ID (kecamatan) dari Raja Ongkir yang menjadi titik asal
    | pengiriman barang merchandise. Dapatkan ID-nya dengan mengakses
    | /ongkir/kecamatan/{city_id} dan cari kecamatan bank sampah Anda.
    | Wajib diisi supaya fitur hitung ongkir di halaman merchandise berfungsi.
    |
    */
    'origin_subdistrict_id' => env('RAJAONGKIR_ORIGIN_SUBDISTRICT_ID', ''),

    /*
    |--------------------------------------------------------------------------
    | Resep Produksi — Jenis bahan yang diperbolehkan (BOM)
    |--------------------------------------------------------------------------
    |
    | Memetakan nama produk ke daftar KODE waste_item yang boleh dipakai
    | sebagai bahan baku produksinya. Operator boleh memakai satu jenis
    | maupun kombinasi beberapa jenis dari daftar ini (jumlah produk mengikuti
    | rasio kg_per_unit produk, mis. 3 kg → 1 pcs).
    |
    | Produk yang TIDAK terdaftar di sini tidak dibatasi jenis bahannya.
    |
    */
    'production_recipes' => (function () {
        // Paving Block & Kursi berbagi daftar bahan yang sama.
        $pavingKursiMaterials = [
            'LDPE', 'MIXED', 'MULTILAYER', 'PET', 'PL1', 'PL10', 'PL11', 'PL11A',
            'PL12', 'PL13', 'PL14', 'PL15', 'PL2', 'PL3', 'CACAHAN', 'EPS', 'FILM',
            'HDPE', 'PL4', 'PL5', 'PL6', 'PL7', 'PL8', 'PL9', 'PP', 'PVC',
            'TUTUP_BOTOL', 'R1', 'L1', 'L2', 'L3', 'L4', 'L6', 'L7', 'BL2',
        ];

        return [
            'Paving Block' => $pavingKursiMaterials,
            'Kursi' => $pavingKursiMaterials,
        ];
    })(),
];
