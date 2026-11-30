<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * careloop_tasks: care tasks, due dates, completion status, and the
     * helper a task is assigned to.
     */
    public function up(): void
    {
        Schema::create('careloop_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('careloop_workspaces')->onDelete('cascade');
            $table->string('title');
            $table->string('category')->nullable();
            $table->date('due_date')->nullable(); // no due date = "No due date"
            $table->string('status')->default('open'); // open | done
            $table->foreignId('assigned_helper_id')->nullable()->constrained('careloop_helpers')->onDelete('set null');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['workspace_id', 'due_date']);
            $table->index(['workspace_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('careloop_tasks');
    }
};
