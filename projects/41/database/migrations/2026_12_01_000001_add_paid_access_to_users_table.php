<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * PRD data model: ownpath_users stores "WorkOS-linked users and paid
     * status". The kit's `users` table is that table — Laravel auth and
     * Cashier require this name, and inside the shared Postgres database it
     * lives in this app's own `ownpath` schema (see DB_SCHEMA). This
     * migration adds the paid status column the PRD calls `paid_access`.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('paid_access')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('paid_access');
        });
    }
};
