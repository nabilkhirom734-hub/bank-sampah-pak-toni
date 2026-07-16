<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('saving_transactions', function (Blueprint $table) {
            $table->string('status')->default('menunggu_qc')->after('points_awarded');
        });
        
        Schema::table('sedekah_transactions', function (Blueprint $table) {
            $table->string('status')->default('menunggu_qc')->after('total_weight');
        });

        Schema::table('saving_transaction_items', function (Blueprint $table) {
            $table->decimal('berat_bersih', 12, 3)->nullable()->after('quantity');
            $table->text('catatan_qc')->nullable()->after('subtotal');
        });
        
        Schema::table('sedekah_transaction_items', function (Blueprint $table) {
            $table->decimal('berat_bersih', 12, 3)->nullable()->after('quantity');
            $table->text('catatan_qc')->nullable()->after('berat_bersih');
        });

        // Set all existing transactions to 'selesai' so they don't break
        DB::table('saving_transactions')->update(['status' => 'selesai']);
        DB::table('sedekah_transactions')->update(['status' => 'selesai']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('saving_transactions', function (Blueprint $table) {
            $table->dropColumn('status');
        });
        
        Schema::table('sedekah_transactions', function (Blueprint $table) {
            $table->dropColumn('status');
        });

        Schema::table('saving_transaction_items', function (Blueprint $table) {
            $table->dropColumn(['berat_bersih', 'catatan_qc']);
        });
        
        Schema::table('sedekah_transaction_items', function (Blueprint $table) {
            $table->dropColumn(['berat_bersih', 'catatan_qc']);
        });
    }
};
