<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Split payments (part cash, part GCash).
 *   payment_method = 'split'
 *   cash_amount    = cash handed over by the customer (before change)
 *   gcash_amount   = amount sent through GCash
 * Cash actually kept = total - gcash_amount.  change_amount = cash_amount - that.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('orders')) {
            return;
        }
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'cash_amount')) {
                $table->decimal('cash_amount', 10, 2)->nullable();
            }
            if (!Schema::hasColumn('orders', 'gcash_amount')) {
                $table->decimal('gcash_amount', 10, 2)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            foreach (['cash_amount', 'gcash_amount'] as $col) {
                if (Schema::hasColumn('orders', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
