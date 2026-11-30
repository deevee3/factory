<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('learning_checklist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_sprint_id')->constrained('learning_user_sprints')->cascadeOnDelete();
            $table->integer('task_order');
            $table->text('task_text');
            $table->boolean('completed')->default(false);
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['user_sprint_id', 'task_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_checklist_items');
    }
};
