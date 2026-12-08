<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ties branches, users and menu items to a business.
 *
 *  - branches.business_id   the business the branch belongs to
 *  - users.business_id      owner / admin / cashier: their business. NULL for a superadmin.
 *  - menu_items.business_id the business that owns the menu item
 *
 * The columns are nullable here so old rows survive; the next migration fills
 * them with the default business, and the application requires a value for
 * every new row. Menu item names were unique across the whole table; they are
 * now unique per business, so two businesses can both sell "California Maki".
 */
return new class extends Migration
{
    private const TABLES = ['branches', 'users', 'menu_items'];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            if (Schema::hasTable($table) && !Schema::hasColumn($table, 'business_id')) {
                Schema::table($table, function (Blueprint $t) use ($table) {
                    $t->unsignedInteger('business_id')->nullable()->index("idx_{$table}_business");
                });
            }
        }

        if (Schema::hasTable('menu_items')) {
            // Drop the old "name is unique" index whatever an imported schema called it.
            foreach (Schema::getIndexes('menu_items') as $index) {
                if (!empty($index['unique']) && empty($index['primary']) && $index['columns'] === ['name']) {
                    Schema::table('menu_items', fn (Blueprint $t) => $t->dropUnique($index['name']));
                }
            }
            if (!Schema::hasIndex('menu_items', 'uq_menu_business_name')) {
                Schema::table('menu_items', fn (Blueprint $t) => $t->unique(['business_id', 'name'], 'uq_menu_business_name'));
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('menu_items')) {
            if (Schema::hasIndex('menu_items', 'uq_menu_business_name')) {
                Schema::table('menu_items', fn (Blueprint $t) => $t->dropUnique('uq_menu_business_name'));
            }
            // Restoring the global unique name fails if two businesses already share a name.
            if (!Schema::hasIndex('menu_items', 'uq_menu_name')) {
                Schema::table('menu_items', fn (Blueprint $t) => $t->unique('name', 'uq_menu_name'));
            }
        }

        foreach (self::TABLES as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'business_id')) {
                Schema::table($table, function (Blueprint $t) use ($table) {
                    $t->dropIndex("idx_{$table}_business");
                    $t->dropColumn('business_id');
                });
            }
        }
    }
};
