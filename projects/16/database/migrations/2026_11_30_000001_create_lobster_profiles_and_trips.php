<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Dock Decision's own tables, namespaced `lobster_*` inside this app's
     * schema in the shared iMac-hosted Postgres (config factory.schema).
     *
     * lobster_profiles is the app profile the PRD describes: role, co-op,
     * season dates, and plan_status. Season dates default to nothing here;
     * the app falls back to the current calendar year when they are empty
     * (PRD edge case "No season dates").
     */
    public function up(): void
    {
        Schema::create('lobster_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('lobster_users')->cascadeOnDelete();
            $table->string('workos_user_id')->nullable();
            $table->string('display_name')->nullable();
            $table->string('email')->nullable();
            $table->string('role')->default('free'); // free | paid | admin
            $table->string('co_op_name')->default('Harbor Lobster Co-op');
            $table->date('season_start')->nullable();
            $table->date('season_end')->nullable();
            $table->string('plan_status')->default('free'); // free | paid | grace
            $table->timestamp('last_recommendation_run_at')->nullable();
            $table->timestamps();

            $table->unique('user_id');
        });

        Schema::create('lobster_trips', function (Blueprint $table) {
            $table->id(); // trip_id
            $table->foreignId('user_id')->nullable()->constrained('lobster_users')->cascadeOnDelete();
            $table->date('trip_date');
            $table->string('location');
            $table->string('weather'); // clear | rain_wind
            $table->integer('catch_count');
            $table->string('gear_issue_type')->nullable();
            $table->decimal('market_price', 8, 2)->nullable();
            $table->text('notes')->nullable();
            $table->string('outcome')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'trip_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lobster_trips');
        Schema::dropIfExists('lobster_profiles');
    }
};
