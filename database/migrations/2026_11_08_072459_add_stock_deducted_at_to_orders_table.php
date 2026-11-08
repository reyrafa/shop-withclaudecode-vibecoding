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
        Schema::table('orders', function (Blueprint $table): void {
            $table->timestamp('stock_deducted_at')->nullable()->after('placed_at');
        });

        // Stock used to be decremented at placement, so every non-cancelled order already took its stock.
        DB::table('orders')
            ->where('status', '!=', 'cancelled')
            ->update(['stock_deducted_at' => DB::raw('placed_at')]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropColumn('stock_deducted_at');
        });
    }
};
