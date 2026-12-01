<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Team membership. workos_user_id points at the local user row created by
     * the WorkOS callback (nullable so a teammate can be invited by email
     * before their first sign-in). role is "owner" or "member".
     */
    public function up(): void
    {
        Schema::create('undo_ledger_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workos_user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->string('email');
            $table->foreignId('team_id')->constrained('undo_ledger_teams')->cascadeOnDelete();
            $table->string('role')->default('member');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('undo_ledger_members');
    }
};
