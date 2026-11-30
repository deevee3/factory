<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The kit's `users` table is this app's app22_users record: it lives in
     * the app22 schema (DB_SCHEMA), the kit's namespacing mechanism. These
     * are the extra columns the PRD's app22_users model calls for.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('default_neighborhood')->nullable();
            $table->string('default_goal')->nullable();
            $table->string('plan')->default('free');
            $table->boolean('promo_unlocked')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'default_neighborhood',
                'default_goal',
                'plan',
                'promo_unlocked',
            ]);
        });
    }
};
