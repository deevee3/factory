<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * exit_ramp_profiles holds this app's role and plan status for a WorkOS
     * user (the PRD's role check), and exit_ramp_settings holds app-level
     * configuration values. The seeded staff_emails value is the reviewer
     * list that grants the staff role on sign-in — replace the placeholder
     * address with the real reviewer address before launch.
     */
    public function up(): void
    {
        Schema::create('exit_ramp_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('workos_user_id')->unique();
            $table->string('email')->nullable();
            $table->string('name')->nullable();
            // 'user' or 'staff' (the reviewer who works the queue).
            $table->string('role')->default('user');
            // 'free', 'exit_plan', or 'review'.
            $table->string('plan_status')->default('free');
            $table->timestamps();
        });

        Schema::create('exit_ramp_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        DB::table('exit_ramp_settings')->insert([
            'key' => 'staff_emails',
            'value' => 'dvaughn@example.com',
            'created_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exit_ramp_settings');
        Schema::dropIfExists('exit_ramp_profiles');
    }
};
