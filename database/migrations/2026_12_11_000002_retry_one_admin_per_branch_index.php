<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Retry of 2026_12_10_000006 (one active admin per branch, enforced by the database).
 *
 * The first attempt used "INT NULL GENERATED ALWAYS AS (...) STORED", which MariaDB (and some older
 * MySQL builds) reject with error 1064, so the index was skipped with a warning. This version uses the
 * shorter "INT AS (...) STORED" form that MySQL 5.7+/8 and MariaDB 10.2.1+ both accept.
 *
 * Like the original it never blocks a deploy: on any problem it logs a warning and leaves the
 * application-level check (which runs when accounts are created) as the only guard.
 */
return new class extends Migration
{
    private const COLUMN = 'active_admin_branch_id';
    private const INDEX  = 'uq_one_active_admin_per_branch';

    private const ACTIVE_ADMIN = "role = 'admin' AND (status IS NULL OR LOWER(status) IN ('active', '')) AND branch_id > 0";

    public function up(): void
    {
        if (!Schema::hasTable('users') || DB::getDriverName() !== 'mysql') {
            return;
        }

        if (Schema::hasColumn('users', self::COLUMN) && Schema::hasIndex('users', self::INDEX)) {
            return; // already in place (the first migration worked on this database)
        }

        $dupes = DB::select(
            'SELECT branch_id, COUNT(*) AS admins FROM users WHERE ' . self::ACTIVE_ADMIN . ' GROUP BY branch_id HAVING COUNT(*) > 1'
        );

        if ($dupes) {
            $ids = implode(', ', array_map(fn ($row) => $row->branch_id, $dupes));
            Log::warning("One-admin-per-branch index (retry) skipped: branch id(s) {$ids} have more than one active admin. Fix them, then run this migration again.");
            return;
        }

        $addedColumn = false;

        try {
            if (!Schema::hasColumn('users', self::COLUMN)) {
                DB::statement(
                    'ALTER TABLE users ADD COLUMN ' . self::COLUMN
                    . ' INT AS (IF(' . self::ACTIVE_ADMIN . ', branch_id, NULL)) STORED'
                );
                $addedColumn = true;
            }

            DB::statement('ALTER TABLE users ADD UNIQUE INDEX ' . self::INDEX . ' (' . self::COLUMN . ')');
        } catch (Throwable $e) {
            Log::warning('One-admin-per-branch index (retry) could not be created: ' . $e->getMessage());

            if ($addedColumn && Schema::hasColumn('users', self::COLUMN)) {
                try {
                    DB::statement('ALTER TABLE users DROP COLUMN ' . self::COLUMN);
                } catch (Throwable $ignored) {
                    // leave it; a later run reuses the column
                }
            }
        }
    }

    public function down(): void
    {
        // Intentionally empty: the original migration's down() removes the column and index.
    }
};
