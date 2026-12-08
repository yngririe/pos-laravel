<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Real `branches` table (Phase 1 of the overhaul).
 *
 * Until now a "branch" was just an admin user (branch_id = admin id, name in
 * users.branch_name). The ids in this table are meant to match the existing
 * branch_id values in users / orders / daily_cash_records / daily_expenses,
 * which is why the backfill migration inserts rows with explicit ids.
 *
 * No foreign keys on purpose: the existing branch_id columns are a mix of
 * signed/unsigned integer types and the legacy data may reference ids that
 * have no admin. Integrity is handled in the application.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('branches')) {
            return;
        }

        Schema::create('branches', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name', 120);
            $table->string('code', 20)->unique('uq_branches_code');
            $table->string('address', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->json('hours')->nullable();     // per-day open/close (Phase 3)
            $table->json('printer')->nullable();   // paper width, auto-print, copies (Phase 3)
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branches');
    }
};
