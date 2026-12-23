<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('menu_items', 'all_branches')) {
            Schema::table('menu_items', fn (Blueprint $t) => $t->boolean('all_branches')->default(true));
        }
        if (!Schema::hasColumn('branch_menu_items', 'sold_here')) {
            // NULL follows menu_items.all_branches; set only when the owner makes an exception.
            Schema::table('branch_menu_items', fn (Blueprint $t) => $t->boolean('sold_here')->nullable());
        }
    }

    public function down(): void
    {
        Schema::table('menu_items', fn (Blueprint $t) => $t->dropColumn('all_branches'));
        Schema::table('branch_menu_items', fn (Blueprint $t) => $t->dropColumn('sold_here'));
    }
};
