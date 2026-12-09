<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * The business does not want GCash reference numbers, so the two columns go.
 *
 * The app never wrote anything but NULL into them. As a safety net, a column that
 * holds a real value in any order is kept (and a warning is logged) instead of
 * being dropped, so this migration can never destroy data.
 */
return new class extends Migration
{
    private const COLUMNS = ['gcash_reference', 'gcash_reference_extra'];

    public function up(): void
    {
        if (!Schema::hasTable('orders')) {
            return;
        }

        foreach (self::COLUMNS as $column) {
            if (!Schema::hasColumn('orders', $column)) {
                continue;
            }

            if (DB::table('orders')->whereNotNull($column)->where($column, '!=', '')->exists()) {
                Log::warning("orders.$column holds values, so the migration kept the column. Review it, then drop it by hand.");
                continue;
            }

            Schema::table('orders', function (Blueprint $table) use ($column) {
                $table->dropColumn($column);
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('orders')) {
            return;
        }

        foreach (self::COLUMNS as $column) {
            if (!Schema::hasColumn('orders', $column)) {
                Schema::table('orders', function (Blueprint $table) use ($column) {
                    $table->string($column, 100)->nullable();
                });
            }
        }
    }
};
