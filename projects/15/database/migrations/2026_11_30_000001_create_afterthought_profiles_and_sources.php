<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * PRD data model: afterthought_profiles (settings + plan state) and
     * afterthought_sources (metadata for imported calendar/inbox/task sources).
     */
    public function up(): void
    {
        Schema::create('afterthought_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('afterthought_users')->cascadeOnDelete();
            $table->string('timezone')->default('UTC');
            $table->json('notification_preferences')->nullable();
            // Free plan: one import. Pro: unlimited, stored as NULL (no cap).
            $table->integer('import_limit')->nullable()->default(1);
            $table->string('plan')->default('free');
            $table->timestamps();

            $table->unique('user_id');
        });

        Schema::create('afterthought_sources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('afterthought_users')->cascadeOnDelete();
            $table->string('type'); // calendar | inbox | tasks
            $table->string('name');
            $table->string('source_ref')->nullable();
            $table->timestamp('imported_at');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('afterthought_sources');
        Schema::dropIfExists('afterthought_profiles');
    }
};
