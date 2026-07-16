<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_sales', function (Blueprint $table) {
            // 'offline' = penjualan langsung (admin mencatat manual)
            // 'online'  = pesanan dari halaman merchandise publik
            $table->string('sale_channel', 16)->default('offline')->after('payment_status');

            // Email pembeli untuk konfirmasi pesanan online
            $table->string('buyer_email', 128)->nullable()->after('buyer_phone');

            // Jam pembelian tercatat (format H:i, disimpan sebagai time)
            $table->time('sale_time')->nullable()->after('transacted_at');
        });
    }

    public function down(): void
    {
        Schema::table('product_sales', function (Blueprint $table) {
            $table->dropColumn(['sale_channel', 'buyer_email', 'sale_time']);
        });
    }
};
