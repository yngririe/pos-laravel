<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Business level (overhaul revision, task 1).
 *
 * A business is one client of the system (for example "Twist & Roll"). It owns
 * its branches, its menu and its staff, and nothing is shared with another
 * business. The superadmin creates businesses; each one gets an owner login.
 *
 * No foreign keys on purpose, same reason as `branches`: the older id columns
 * mix signed and unsigned integers. Integrity is handled in the application.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('businesses')) {
            return;
        }

        Schema::create('businesses', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name', 120);
            $table->string('code', 20)->unique('uq_businesses_code');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('businesses');
    }
};
