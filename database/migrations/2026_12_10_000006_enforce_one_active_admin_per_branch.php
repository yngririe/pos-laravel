<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * One active admin per branch, enforced by the database.
 *
 * MySQL has no partial unique index, so a stored generated column holds the
 * branch id only for an active admin (NULL for everyone else, and NULLs do not
 * collide) and carries the unique index. A disabled admin can therefore stay on
 * record while a new admin takes over the branch. Re-enabling an old admin while
 * another is active is rejected by the database.
 *
 * This migration never blocks the deploy. If two active admins already share a
 * branch, or the database does not support generated columns, it logs a warning
 * and skips; the application still enforces the rule when accounts are created.
 * Admins are expected to have branch_id set (migration 2026_12_09_000003 did that).
 */
return new class extends Migration
{
    private const COLUMN = 'active_admin_branch_id';
    private const INDEX  = 'uq_one_active_admin_per_branch';

    private const ACTIVE_ADMIN = "role = 'admin' AND (status IS NULL OR LOWER(status) IN ('active', '')) AND branch_id > 0";

    public function up(): void
    {
        if (!Schema::hasTable('users') || DB::getDriverName() !== 'mysql' || Schema::hasColumn('users', self::COLUMN)) {
            return;
        }

        $dupes = DB::select(
            'SELECT branch_id, COUNT(*) AS admins FROM users WHERE ' . self::ACTIVE_ADMIN . ' GROUP BY branch_id HAVING COUNT(*) > 1'
        );

        if ($dupes) {
            $ids = implode(', ', array_map(fn ($row) => $row->branch_id, $dupes));
            Log::warning("One-admin-per-branch index skipped: branch id(s) {$ids} have more than one active admin. Fix them, then run this migration again.");
            return;
        }

        try {
            DB::statement(
                'ALTER TABLE users ADD COLUMN ' . self::COLUMN
                . ' INT NULL GENERATED ALWAYS AS (IF(' . self::ACTIVE_ADMIN . ', branch_id, NULL)) STORED'
            );
            DB::statement('ALTER TABLE users ADD UNIQUE INDEX ' . self::INDEX . ' (' . self::COLUMN . ')');
        } catch (Throwable $e) {
            Log::warning('One-admin-per-branch index could not be created: ' . $e->getMessage());

            if (Schema::hasColumn('users', self::COLUMN)) {
                try {
                    DB::statement('ALTER TABLE users DROP COLUMN ' . self::COLUMN);
                } catch (Throwable $ignored) {
                    // Leave the column; a later run sees it and stops.
                }
            }
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('users') || DB::getDriverName() !== 'mysql' || !Schema::hasColumn('users', self::COLUMN)) {
            return;
        }

        if (Schema::hasIndex('users', self::INDEX)) {
            DB::statement('ALTER TABLE users DROP INDEX ' . self::INDEX);
        }
        DB::statement('ALTER TABLE users DROP COLUMN ' . self::COLUMN);
    }
};
