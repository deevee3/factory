<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * hold_agent_payments: every Stripe charge/subscription event that
     * grants or withholds credits. stripe_payment_id is unique, so a
     * duplicate or replayed webhook can never grant credits twice.
     *
     * hold_agent_documents: receipts, confirmations and bill PDFs, stored
     * on the PHP host (storage/app/private) and referenced here. Download
     * routes check task ownership before serving a file.
     *
     * hold_agent_events: the audit trail for status changes, uploads,
     * approvals, refunds, and agent assignments.
     */
    public function up(): void
    {
        Schema::create('hold_agent_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('hold_agent_users')->cascadeOnDelete();
            $table->foreignId('task_id')->nullable()->constrained('hold_agent_tasks')->nullOnDelete();
            $table->string('stripe_payment_id')->unique();
            $table->string('plan');                 // pay_per_call | monthly
            $table->integer('amount');              // cents
            $table->string('status');               // pending | completed | failed | refunded
            $table->integer('credits_granted')->default(0);
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });

        Schema::create('hold_agent_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained('hold_agent_tasks')->cascadeOnDelete();
            $table->string('filename');
            $table->string('storage_path');
            $table->string('mime_type');
            $table->foreignId('uploaded_by')->nullable()
                ->constrained('hold_agent_users')->nullOnDelete();
            $table->timestamps();

            $table->index('task_id');
        });

        Schema::create('hold_agent_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->nullable()->constrained('hold_agent_tasks')->nullOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('hold_agent_users')->nullOnDelete();
            $table->string('event_type');
            $table->text('message');
            $table->timestamp('created_at');

            $table->index('task_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hold_agent_events');
        Schema::dropIfExists('hold_agent_documents');
        Schema::dropIfExists('hold_agent_payments');
    }
};
