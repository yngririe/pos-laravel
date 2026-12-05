<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Syncs the Sushi tab with the current printed menu (name, price, picture).
 * Items are matched by name, so existing order history is untouched.
 * Garden Maki is no longer on the menu, so it is hidden (not deleted).
 */
return new class extends Migration
{
    private const ITEMS = [
        ['Eruption',            229, 184, 'eruption.png'],
        ['Red Hot Chili Roll',  189, 152, 'redhotchili.png'],
        ['Crabby Cluck Roll',   189, 152, 'crabbycluck.png'],
        ['Cheesy Cluck Roll',   179, 144, 'cheesycluck.png'],
        ['Cheesy Shrimp Bomb',  174, 140, 'cheesyshrimp.png'],
        ['Crazy Crab',          164, 132, 'crazycrab.png'],
        ['Tori Floss Maki',     154, 124, 'torifloss.png'],
        ['Ebi Tempura Roll',    154, 124, 'ebitemp.png'],
        ['Mango Craze',         154, 124, 'mangocraze.png'],
        ['California Maki',     144, 116, 'calimaki.png'],
    ];

    public function up(): void
    {
        if (!Schema::hasTable('menu_items')) {
            return;
        }
        $hasActive = Schema::hasColumn('menu_items', 'is_active');

        foreach (self::ITEMS as [$name, $price, $disc, $file]) {
            $row = [
                'price'            => $price,
                'discounted_price' => $disc,
                'category'         => 'sushi',
                'image'            => 'assets/images/' . $file,
            ];
            if ($hasActive) {
                $row['is_active'] = 1;
            }
            $q = DB::table('menu_items')->where('name', $name);
            if ($q->exists()) {
                $q->update($row);
            } else {
                DB::table('menu_items')->insert(['name' => $name] + $row);
            }
        }

        if ($hasActive) {
            DB::table('menu_items')->where('name', 'Garden Maki')->update(['is_active' => 0]);
        }
    }

    public function down(): void
    {
        // Prices/images are intentionally not rolled back.
    }
};
