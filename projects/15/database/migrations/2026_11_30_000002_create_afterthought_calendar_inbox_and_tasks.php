<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * PRD data model: afterthought_calendar_events, afterthought_inbox_messages,
     * afterthought_tasks. These are the rows the rule engine reads; imports write
     * into them.
     */
    public function up(): void
    {
        Schema::create('afterthought_calendar_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('afterthought_users')->cascadeOnDelete();
            $table->foreignId('source_id')->nullable()->constrained('afterthought_sources')->cascadeOnDelete();
            $table->string('title');
            $table->timestamp('start_at');
            $table->timestamp('end_at')->nullable();
            $table->string('attendees')->nullable();
            $table->string('status')->default('confirmed');
            $table->timestamps();

            $table->index(['user_id', 'start_at']);
        });

        Schema::create('afterthought_inbox_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('afterthought_users')->cascadeOnDelete();
            $table->foreignId('source_id')->nullable()->constrained('afterthought_sources')->cascadeOnDelete();
            $table->string('sender');
            $table->string('subject');
            $table->text('body')->nullable();
            $table->timestamp('received_at');
            $table->string('status')->default('unread');
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });

        Schema::create('afterthought_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('afterthought_users')->cascadeOnDelete();
            $table->string('title');
            $table->timestamp('due_at')->nullable();
            $table->string('priority')->default('medium');
            $table->string('status')->default('open');
            $table->foreignId('source_id')->nullable()->constrained('afterthought_sources')->cascadeOnDelete();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('afterthought_tasks');
        Schema::dropIfExists('afterthought_inbox_messages');
        Schema::dropIfExists('afterthought_calendar_events');
    }
};
