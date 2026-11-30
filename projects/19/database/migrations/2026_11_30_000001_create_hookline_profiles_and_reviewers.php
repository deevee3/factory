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
     * App profile fields and the named human reviewers. The PRD's roles
     * (free, paying, reviewer, admin) live on hookline_user_profiles; a
     * reviewer is a hookline_reviewers row linked to a WorkOS user, with
     * capacity in hookline_reviewer_availability.
     *
     * Day-one seed users are inserted here so the review loop is populated
     * straight after `php artisan migrate` — no extra seeder step.
     */
    public function up(): void
    {
        Schema::create('hookline_user_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('hookline_users')->cascadeOnDelete();
            $table->string('display_name')->nullable();
            $table->string('company')->nullable();
            $table->string('contact_email')->nullable();
            // 'free' | 'paying' | 'reviewer' | 'admin'
            $table->string('role')->default('free');
            $table->timestamps();
        });

        Schema::create('hookline_reviewers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('hookline_users')->cascadeOnDelete();
            $table->string('name');
            $table->string('role');
            $table->string('email');
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('hookline_reviewer_availability', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reviewer_id')->constrained('hookline_reviewers')->cascadeOnDelete();
            $table->integer('max_deliverables')->default(3);
            $table->string('active_hours')->default('Mon-Fri 09:00-17:00');
            $table->timestamps();
        });

        // Day-one seed: the buyer from the PRD, the named reviewers, and the
        // factory admin who provisions them.
        $seedUsers = [
            ['workos_id' => 'workos_seed_lena', 'name' => 'Lena Alvarez', 'email' => 'lena@example.com'],
            ['workos_id' => 'workos_seed_maya', 'name' => 'Maya Chen', 'email' => 'maya.chen@example.com'],
            ['workos_id' => 'workos_seed_priya', 'name' => 'Priya Nair', 'email' => 'priya.nair@example.com'],
            ['workos_id' => 'workos_seed_admin', 'name' => 'Den Factory Admin', 'email' => 'factory-admin@example.com'],
        ];

        foreach ($seedUsers as $seedUser) {
            DB::table('hookline_users')->insert([
                'workos_id' => $seedUser['workos_id'],
                'name' => $seedUser['name'],
                'email' => $seedUser['email'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $lenaId = DB::table('hookline_users')->where('workos_id', 'workos_seed_lena')->value('id');
        $mayaId = DB::table('hookline_users')->where('workos_id', 'workos_seed_maya')->value('id');
        $priyaId = DB::table('hookline_users')->where('workos_id', 'workos_seed_priya')->value('id');
        $adminId = DB::table('hookline_users')->where('workos_id', 'workos_seed_admin')->value('id');

        DB::table('hookline_user_profiles')->insert([
            ['user_id' => $lenaId, 'display_name' => 'Lena Alvarez', 'company' => 'Northline Supplies', 'contact_email' => 'lena@example.com', 'role' => 'paying', 'created_at' => now(), 'updated_at' => now()],
            ['user_id' => $mayaId, 'display_name' => 'Maya Chen', 'company' => 'Hookline Review', 'contact_email' => 'maya.chen@example.com', 'role' => 'reviewer', 'created_at' => now(), 'updated_at' => now()],
            ['user_id' => $priyaId, 'display_name' => 'Priya Nair', 'company' => 'Hookline Review', 'contact_email' => 'priya.nair@example.com', 'role' => 'reviewer', 'created_at' => now(), 'updated_at' => now()],
            ['user_id' => $adminId, 'display_name' => 'Den Factory Admin', 'company' => 'The Den', 'contact_email' => 'factory-admin@example.com', 'role' => 'admin', 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('hookline_reviewers')->insert([
            ['user_id' => $mayaId, 'name' => 'Maya Chen', 'role' => 'Operations Reviewer', 'email' => 'maya.chen@example.com', 'active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['user_id' => $priyaId, 'name' => 'Priya Nair', 'role' => 'Compliance Reviewer', 'email' => 'priya.nair@example.com', 'active' => false, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $mayaReviewerId = DB::table('hookline_reviewers')->where('name', 'Maya Chen')->value('id');
        $priyaReviewerId = DB::table('hookline_reviewers')->where('name', 'Priya Nair')->value('id');

        DB::table('hookline_reviewer_availability')->insert([
            ['reviewer_id' => $mayaReviewerId, 'max_deliverables' => 5, 'active_hours' => 'Mon-Fri 09:00-17:00', 'created_at' => now(), 'updated_at' => now()],
            ['reviewer_id' => $priyaReviewerId, 'max_deliverables' => 2, 'active_hours' => 'Wed-Thu 10:00-14:00', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hookline_reviewer_availability');
        Schema::dropIfExists('hookline_reviewers');
        Schema::dropIfExists('hookline_user_profiles');
    }
};
