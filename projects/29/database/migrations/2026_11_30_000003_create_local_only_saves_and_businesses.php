<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Saves (signed-in user × item) and businesses (the local Cincinnati
     * businesses that can claim a featured listing). Neither is seeded: the
     * PRD's day-one seed is neighborhoods, items, and rule terms only.
     */
    public function up(): void
    {
        Schema::create('local_only_saves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('local_only_users')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('local_only_items')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'item_id']);
        });

        Schema::create('local_only_businesses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('local_only_users')->cascadeOnDelete();
            $table->string('name');
            $table->string('contact_email')->nullable();
            // 'free' = submitted listings only, 'featured' = an active Stripe
            // subscription is paying for at least one listing.
            $table->string('status')->default('free');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('local_only_businesses');
        Schema::dropIfExists('local_only_saves');
    }
};
