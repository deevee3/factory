<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app22_user_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            // A user action points at either a seed/pack action row or a paid
            // featured listing — one of the two, never both.
            $table->foreignId('action_id')->nullable()->constrained('app22_actions')->cascadeOnDelete();
            $table->foreignId('featured_listing_id')->nullable()->constrained('app22_featured_listings')->cascadeOnDelete();
            $table->enum('status', ['pending', 'completed'])->default('pending');
            $table->timestamp('completed_at')->nullable();
            $table->string('proof_type')->nullable(); // timestamp | note | photo
            $table->text('proof_note')->nullable();
            $table->string('proof_photo_path')->nullable();
            $table->timestamp('timestamp')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app22_user_actions');
    }
};
