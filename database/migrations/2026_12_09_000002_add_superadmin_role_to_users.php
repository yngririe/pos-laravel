<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Adds `superadmin` to users.role. Existing values ('admin', 'cashier') and
 * the default ('admin') are unchanged. A superadmin has branch_id = NULL.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('users') || DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("ALTER TABLE users MODIFY role ENUM('superadmin','admin','cashier') NOT NULL DEFAULT 'admin'");
    }

    public function down(): void
    {
        if (!Schema::hasTable('users') || DB::getDriverName() !== 'mysql') {
            return;
        }

        if (DB::table('users')->where('role', 'superadmin')->exists()) {
            throw new RuntimeException('Cannot roll back: superadmin accounts exist. Remove or change them first.');
        }

        DB::statement("ALTER TABLE users MODIFY role ENUM('admin','cashier') NOT NULL DEFAULT 'admin'");
    }
};
