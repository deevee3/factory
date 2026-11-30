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
     * Rooms, membership, invite codes and room rules. The PRD ships seed data
     * on day one — the demo room "Den Deal Room Demo" with invite code
     * DEN-DEALS-2026 and the five default rules — so the app is usable the
     * moment `php artisan migrate` finishes.
     */
    public function up(): void
    {
        Schema::create('den_rooms_rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('host_user_id')->nullable()->constrained('den_rooms_users')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            // The room's current invite code. Unique, per the PRD constraint.
            $table->string('invite_code')->unique();
            // 'active' = paid and writable, 'inactive' = cancelled, 'past_due' = read-only.
            $table->string('status')->default('inactive');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('den_rooms_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('den_rooms_rooms')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('den_rooms_users')->cascadeOnDelete();
            $table->string('role')->default('member'); // 'host' or 'member'
            $table->timestamp('joined_at')->nullable();
            $table->unique(['room_id', 'user_id']);
        });

        Schema::create('den_rooms_invites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('den_rooms_rooms')->cascadeOnDelete();
            $table->string('code');
            // Null means the code never expires.
            $table->timestamp('expires_at')->nullable();
            $table->foreignId('created_by_user_id')->nullable()->constrained('den_rooms_users')->cascadeOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->index('code');
        });

        Schema::create('den_rooms_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('den_rooms_rooms')->cascadeOnDelete();
            $table->string('rule_key');
            $table->string('rule_value');
            $table->unique(['room_id', 'rule_key']);
        });

        // Day-one seed: the demo room. It has no host yet — a signed-in user
        // becomes the host when they subscribe and create their own room.
        DB::table('den_rooms_rooms')->insert([
            'title' => 'Den Deal Room Demo',
            'description' => 'A small private room for trusted friends and deal hunters to share questions, recommendations, and local deals.',
            'invite_code' => 'DEN-DEALS-2026',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $roomId = DB::table('den_rooms_rooms')->where('invite_code', 'DEN-DEALS-2026')->value('id');

        DB::table('den_rooms_invites')->insert([
            'room_id' => $roomId,
            'code' => 'DEN-DEALS-2026',
            'expires_at' => null,
            'created_by_user_id' => null,
            'created_at' => now(),
        ]);

        foreach ([
            'require_invite' => 'true',
            'allow_deals' => 'true',
            'max_members' => '50',
            'public_discovery' => 'false',
            'reply_enabled' => 'true',
        ] as $key => $value) {
            DB::table('den_rooms_rules')->insert([
                'room_id' => $roomId,
                'rule_key' => $key,
                'rule_value' => $value,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('den_rooms_rules');
        Schema::dropIfExists('den_rooms_invites');
        Schema::dropIfExists('den_rooms_members');
        Schema::dropIfExists('den_rooms_rooms');
    }
};
