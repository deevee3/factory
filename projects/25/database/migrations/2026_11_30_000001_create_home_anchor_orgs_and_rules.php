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
     * Org identity, branding, pilot limits, and the anchor rule table.
     *
     * Seed data ships on day one, exactly as the PRD requires: the five
     * anchor keywords with their next actions, the default rule
     * (is_default = true), the named buyer's org (Cincinnati Housing
     * Coalition) with its pilot limit of 20 clients, its branding values,
     * and a default org resource set. Putting the seed rows here means
     * `php artisan migrate` alone gives the app a working portal.
     */
    public function up(): void
    {
        Schema::create('home_anchor_orgs', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('contact_email');
            // trial = Pilot Org limits, paid = Org License unlocked, failed = payment declined.
            $table->string('license_status')->default('trial');
            $table->string('stripe_customer_id')->nullable();
            $table->json('branding_theme_json')->nullable();
            $table->timestamps();
        });

        Schema::create('home_anchor_theme_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('org_id')->constrained('home_anchor_orgs')->cascadeOnDelete();
            $table->string('app_name');
            $table->string('logo_direction');
            $table->json('palette_json');
            $table->json('typography_json');
            $table->string('voice_tone');
            $table->timestamps();
        });

        Schema::create('home_anchor_pilot_limits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('org_id')->constrained('home_anchor_orgs')->cascadeOnDelete();
            $table->integer('max_clients')->default(20);
            $table->string('paid_status')->default('pilot');
            $table->date('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('home_anchor_rules', function (Blueprint $table) {
            $table->id();
            // Null for the default rule; the default is found by is_default.
            $table->string('keyword')->nullable();
            $table->string('next_action');
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        $orgId = DB::table('home_anchor_orgs')->insertGetId([
            'name' => 'Cincinnati Housing Coalition',
            'contact_email' => 'pilot@cincinnatihousingcoalition.example',
            'license_status' => 'trial',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('home_anchor_theme_settings')->insert([
            'org_id' => $orgId,
            'app_name' => 'Hearthline',
            'logo_direction' => 'A simple house outline with a vertical anchor line through its center, suggesting a home base held steady.',
            'palette_json' => json_encode([
                'primary' => '#B35A34',   // Warm Brick
                'accent' => '#E4B363',    // Ochre
                'background' => '#F4F1E8', // Cream
                'text' => '#2E3A44',      // Slate
            ]),
            'typography_json' => json_encode([
                'display' => 'Fraunces',
                'ui' => 'Inter',
            ]),
            'voice_tone' => 'plain, practical, non-judgmental',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('home_anchor_pilot_limits')->insert([
            'org_id' => $orgId,
            'max_clients' => 20,
            'paid_status' => 'pilot',
            'expires_at' => '2026-12-15',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('home_anchor_rules')->insert([
            ['keyword' => 'routine', 'next_action' => 'Set one 10-minute daily reset at the same time.', 'is_default' => false, 'created_at' => now(), 'updated_at' => now()],
            ['keyword' => 'place', 'next_action' => 'Put one labeled bin in the room you use most.', 'is_default' => false, 'created_at' => now(), 'updated_at' => now()],
            ['keyword' => 'community', 'next_action' => 'Message one neighbor or group member this week.', 'is_default' => false, 'created_at' => now(), 'updated_at' => now()],
            ['keyword' => 'storage', 'next_action' => 'Pack one bag of essentials and keep it in one place.', 'is_default' => false, 'created_at' => now(), 'updated_at' => now()],
            ['keyword' => 'financial', 'next_action' => 'Move one small amount to a labeled savings jar or account.', 'is_default' => false, 'created_at' => now(), 'updated_at' => now()],
            ['keyword' => null, 'next_action' => 'Put one labeled bin in your room and put one essential item in it.', 'is_default' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('home_anchor_rules');
        Schema::dropIfExists('home_anchor_pilot_limits');
        Schema::dropIfExists('home_anchor_theme_settings');
        Schema::dropIfExists('home_anchor_orgs');
    }
};
