<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fixed discounted prices printed on the Pick & Pair menu.
 *   discounted_price_20 = price when the 20% discount is chosen
 *   discounted_price_10 = price when the 10% discount is chosen
 * Items where these are NULL keep using the normal percentage rule, except
 * Pick & Pair platters, which then get no 20% / 10% discount (as on the menu).
 */
return new class extends Migration
{
    private const PRICES = [
        'Crabby Cluck Roll x Cheesy Cluck Roll' => [159, 179],
        'Tori Floss Maki x Crazy Crab'          => [139, 154],
        'Tori Floss Maki x Mango Craze'         => [134, 149],
        'Tori Floss Maki x California Maki'     => [130, 145],
    ];

    public function up(): void
    {
        if (!Schema::hasTable('menu_items')) {
            return;
        }
        Schema::table('menu_items', function (Blueprint $table) {
            if (!Schema::hasColumn('menu_items', 'discounted_price_20')) {
                $table->decimal('discounted_price_20', 10, 2)->nullable();
            }
            if (!Schema::hasColumn('menu_items', 'discounted_price_10')) {
                $table->decimal('discounted_price_10', 10, 2)->nullable();
            }
        });

        foreach (self::PRICES as $name => [$p20, $p10]) {
            DB::table('menu_items')->where('name', $name)->update([
                'discounted_price_20' => $p20,
                'discounted_price_10' => $p10,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('menu_items', function (Blueprint $table) {
            foreach (['discounted_price_20', 'discounted_price_10'] as $col) {
                if (Schema::hasColumn('menu_items', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
