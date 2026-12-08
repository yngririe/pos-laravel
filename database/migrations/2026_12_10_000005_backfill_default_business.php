<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Puts everything that exists today into one business, "Twist & Roll", so the
 * current branches, staff and menu keep working with no row deleted.
 *
 * Only rows whose business_id is still NULL are touched, so it is safe to run
 * again. Superadmin accounts keep business_id NULL. No owner account is created
 * here: the superadmin creates the owner login (task 2).
 */
return new class extends Migration
{
    private const NAME = 'Twist & Roll';
    private const CODE = 'TNR';

    public function up(): void
    {
        foreach (['businesses', 'branches', 'users', 'menu_items'] as $table) {
            if (!Schema::hasTable($table)) {
                return;
            }
        }
        foreach (['branches', 'users', 'menu_items'] as $table) {
            if (!Schema::hasColumn($table, 'business_id')) {
                return;
            }
        }

        $businessId = DB::table('businesses')->orderBy('id')->value('id');

        if (!$businessId) {
            $now = now();
            $businessId = DB::table('businesses')->insertGetId([
                'name'       => self::NAME,
                'code'       => self::CODE,
                'is_active'  => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        DB::table('branches')->whereNull('business_id')->update(['business_id' => $businessId]);
        DB::table('menu_items')->whereNull('business_id')->update(['business_id' => $businessId]);
        DB::table('users')
            ->whereNull('business_id')
            ->whereIn('role', ['owner', 'admin', 'cashier'])
            ->update(['business_id' => $businessId]);
    }

    public function down(): void
    {
        // Nothing to undo: the business_id columns are dropped by their own migration.
    }
};
