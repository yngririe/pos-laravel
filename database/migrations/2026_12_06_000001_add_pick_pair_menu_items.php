<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the "Pick & Pair" combo platters to menu_items (category = 'pick-pair').
 * Safe to re-run: rows are matched by name, so nothing is duplicated.
 */
return new class extends Migration
{
    private const ITEMS = [
        ['Crabby Cluck Roll x Cheesy Cluck Roll', 195, 'crabby_x_cheesy_cluck.png'],
        ['Tori Floss Maki x Crazy Crab',          170, 'tori_x_crazy.png'],
        ['Crazy Crab x Mango Craze',              170, 'crazy_x_mango.png'],
        ['Tori Floss Maki x Mango Craze',         165, 'tori_x_mango.png'],
        ['California Maki x Crazy Crab',          165, 'cali_x_crazy.png'],
        ['Tori Floss Maki x California Maki',     160, 'tori_x_cali.png'],
        ['California Maki x Mango Craze',         160, 'cali_x_mango.png'],
    ];

    public function up(): void
    {
        if (!Schema::hasTable('menu_items')) {
            return;
        }

        $hasActive = Schema::hasColumn('menu_items', 'is_active');

        foreach (self::ITEMS as [$name, $price, $file]) {
            $row = [
                'price'            => $price,
                'discounted_price' => null,
                'category'         => 'pick-pair',
                'image'            => 'assets/images/pickpair/' . $file,
            ];
            if ($hasActive) {
                $row['is_active'] = 1;
            }

            if (DB::table('menu_items')->where('name', $name)->exists()) {
                DB::table('menu_items')->where('name', $name)->update($row);
            } else {
                DB::table('menu_items')->insert(['name' => $name] + $row);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('menu_items')) {
            DB::table('menu_items')->whereIn('name', array_column(self::ITEMS, 0))->delete();
        }
    }
};
