<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-branch overrides of the business menu.
 *
 * `menu_items` is the business's master menu. A row here exists only when one
 * branch differs from it, so an item with no row is available at the master
 * price. NULL in a price column means "use the master value".
 *
 *   is_available        0 = hidden in this branch only
 *   price               branch regular price
 *   discounted_price    branch discounted price
 *   discounted_price_20 / _10   branch fixed 20% / 10% prices
 *
 * No foreign keys (the id columns of the older tables are not all the same
 * type); the application removes a branch's overrides when a menu item is deleted.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('branch_menu_items')) {
            return;
        }

        Schema::create('branch_menu_items', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('branch_id');
            $table->unsignedInteger('menu_item_id');
            $table->boolean('is_available')->default(true);
            $table->decimal('price', 10, 2)->nullable();
            $table->decimal('discounted_price', 10, 2)->nullable();
            $table->decimal('discounted_price_20', 10, 2)->nullable();
            $table->decimal('discounted_price_10', 10, 2)->nullable();
            $table->timestamps();

            $table->unique(['branch_id', 'menu_item_id'], 'uq_branch_menu_item');
            $table->index('menu_item_id', 'idx_bmi_menu_item');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branch_menu_items');
    }
};
