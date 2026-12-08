<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Adds `owner` to users.role: the login of a business (it sees every branch of
 * that business and creates its branches and branch admins).
 *
 * Roles after this migration: superadmin (no business, no branch), owner
 * (business, no branch), admin (one branch) and cashier (one branch).
 * Existing values and the default ('admin') are unchanged.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('users') || DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("ALTER TABLE users MODIFY role ENUM('superadmin','owner','admin','cashier') NOT NULL DEFAULT 'admin'");
    }

    public function down(): void
    {
        if (!Schema::hasTable('users') || DB::getDriverName() !== 'mysql') {
            return;
        }

        if (DB::table('users')->where('role', 'owner')->exists()) {
            throw new RuntimeException('Cannot roll back: owner accounts exist. Remove or change them first.');
        }

        DB::statement("ALTER TABLE users MODIFY role ENUM('superadmin','admin','cashier') NOT NULL DEFAULT 'admin'");
    }
};
