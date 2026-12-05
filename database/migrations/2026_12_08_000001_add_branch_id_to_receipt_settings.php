<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-branch receipt settings.
 *
 * Until now `receipt_settings` held one shared row (id = 1) for every branch.
 * `branch_id` lets each branch keep its own row. The existing row keeps
 * `branch_id = NULL` and acts as the shared default: a branch that has never
 * saved its own settings keeps seeing (and printing) that row, and the first
 * save creates the branch's own copy. No rows are changed or removed.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('receipt_settings') || Schema::hasColumn('receipt_settings', 'branch_id')) {
            return;
        }

        Schema::table('receipt_settings', function (Blueprint $table) {
            // NULL = shared default row. MySQL allows many NULLs in a unique index.
            $table->integer('branch_id')->nullable()->unique('uq_receipt_branch')->after('id');
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('receipt_settings') || !Schema::hasColumn('receipt_settings', 'branch_id')) {
            return;
        }

        Schema::table('receipt_settings', function (Blueprint $table) {
            $table->dropUnique('uq_receipt_branch');
            $table->dropColumn('branch_id');
        });
    }
};
