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
            // ── Midtrans ────────────────────────────────────────────
            $table->string('midtrans_order_id', 64)->nullable()->unique()->after('id');
            $table->string('snap_token', 255)->nullable()->after('midtrans_order_id');

            // ── Shipping ────────────────────────────────────────────
            $table->text('shipping_address')->nullable()->after('buyer_email');
            $table->string('shipping_province', 128)->nullable()->after('shipping_address');
            $table->string('shipping_city', 128)->nullable()->after('shipping_province');
            $table->string('shipping_subdistrict', 128)->nullable()->after('shipping_city');
            $table->decimal('shipping_cost', 14, 2)->default(0)->after('shipping_subdistrict');
            $table->string('shipping_courier', 64)->nullable()->after('shipping_cost');
            $table->string('shipping_etd', 32)->nullable()->after('shipping_courier');
        });
    }

    public function down(): void
    {
        Schema::table('product_sales', function (Blueprint $table) {
            $table->dropColumn([
                'midtrans_order_id',
                'snap_token',
                'shipping_address',
                'shipping_province',
                'shipping_city',
                'shipping_subdistrict',
                'shipping_cost',
                'shipping_courier',
                'shipping_etd',
            ]);
        });
    }
};
