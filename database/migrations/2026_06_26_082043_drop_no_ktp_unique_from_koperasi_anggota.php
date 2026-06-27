<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('koperasi_anggota', function (Blueprint $table) {
            // Menghapus kunci unique bawaan MySQL agar SoftDelete Laravel bisa bekerja
            $table->dropUnique('koperasi_anggota_no_ktp_unique');
        });
    }

    public function down(): void
    {
        Schema::table('koperasi_anggota', function (Blueprint $table) {
            $table->unique('no_ktp', 'koperasi_anggota_no_ktp_unique');
        });
    }
};