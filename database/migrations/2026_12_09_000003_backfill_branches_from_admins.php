<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Creates one `branches` row for every branch id already in use, keeping the
 * SAME id, so orders / expenses / cash records / cashiers stay attached to
 * the right branch with no data rewritten.
 *
 * Branch ids are collected from users.branch_id, admins (branch_id, or their
 * own id when unset) and the branch_id columns of the sales/finance tables.
 * The name comes from the owning admin's users.branch_name; an id with no
 * admin gets "Branch <id>". Safe to run more than once.
 */
return new class extends Migration
{
    private const TABLES_WITH_BRANCH = ['orders', 'daily_cash_records', 'daily_expenses'];

    public function up(): void
    {
        if (!Schema::hasTable('branches') || !Schema::hasTable('users')) {
            return;
        }

        // An admin owns their own branch when branch_id is unset (see Pos::branchId()).
        DB::table('users')
            ->where('role', 'admin')
            ->where(function ($q) {
                $q->whereNull('branch_id')->orWhere('branch_id', 0);
            })
            ->update(['branch_id' => DB::raw('id')]);

        $ids = DB::table('users')->where('branch_id', '>', 0)->pluck('branch_id')->all();

        foreach (self::TABLES_WITH_BRANCH as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'branch_id')) {
                $ids = array_merge($ids, DB::table($table)->where('branch_id', '>', 0)->distinct()->pluck('branch_id')->all());
            }
        }

        $ids = array_values(array_unique(array_map('intval', $ids)));
        sort($ids);

        $now = now();
        foreach ($ids as $id) {
            if (DB::table('branches')->where('id', $id)->exists()) {
                continue;
            }

            $name = DB::table('users')
                ->where('role', 'admin')
                ->where('branch_id', $id)
                ->orderBy('id')
                ->value('branch_name');

            DB::table('branches')->insert([
                'id'         => $id,
                'name'       => trim((string) $name) !== '' ? trim((string) $name) : "Branch {$id}",
                'code'       => sprintf('BR-%03d', $id),
                'is_active'  => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        // Nothing to undo: the branches table is dropped by its own migration's down().
    }
};
