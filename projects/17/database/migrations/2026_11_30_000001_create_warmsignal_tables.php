<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * WarmSignal's own tables, namespaced with the warmsignal_ prefix inside
     * the shared iMac-hosted database (per-app schema from DB_SCHEMA). Every
     * column comes from the PRD data model. In disconnected (SQLite) mode the
     * same tables are created in the local file.
     */
    public function up(): void
    {
        Schema::create('warmsignal_audits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->string('name');
            $table->string('status')->default('active'); // public = sample audit shown on the landing page
            $table->timestamps();

            $table->index('user_id');
            $table->index('status');
        });

        Schema::create('warmsignal_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('audit_id')->constrained('warmsignal_audits')->cascadeOnDelete();
            $table->string('task_text');
            $table->timestamps();

            $table->index('audit_id');
        });

        Schema::create('warmsignal_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('audit_id')->constrained('warmsignal_audits')->cascadeOnDelete();
            $table->string('keyword');
            $table->string('detail');
            $table->string('reply_ask');
            $table->string('reply_why');
            $table->timestamps();

            $table->index('audit_id');
        });

        Schema::create('warmsignal_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('audit_id')->constrained('warmsignal_audits')->cascadeOnDelete();
            $table->foreignId('rule_id')->nullable()->constrained('warmsignal_rules')->cascadeOnDelete();
            $table->string('detail');
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->index('audit_id');
        });

        Schema::create('warmsignal_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('audit_id')->constrained('warmsignal_audits')->cascadeOnDelete();
            $table->foreignId('task_id')->nullable()->constrained('warmsignal_tasks')->cascadeOnDelete();
            $table->foreignId('detail_id')->nullable()->constrained('warmsignal_details')->cascadeOnDelete();
            $table->string('action'); // ask | why | forget
            $table->string('reply');
            $table->timestamps();

            $table->index('audit_id');
            $table->index('created_at');
        });

        Schema::create('warmsignal_forgets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('audit_id')->constrained('warmsignal_audits')->cascadeOnDelete();
            $table->foreignId('detail_id')->constrained('warmsignal_details')->cascadeOnDelete();
            $table->timestamp('forgotten_at')->nullable();
            $table->timestamps();

            $table->index('audit_id');
        });

        Schema::create('warmsignal_plan_grants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('plan'); // free | pilot | team
            $table->string('stripe_customer_id')->nullable();
            $table->string('stripe_subscription_id')->nullable();
            $table->string('status')->default('active'); // active | expired | revoked
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index('user_id');
            $table->index('plan');
        });

        Schema::create('warmsignal_pilot_status', function (Blueprint $table) {
            $table->id();
            $table->foreignId('audit_id')->constrained('warmsignal_audits')->cascadeOnDelete();
            $table->string('buyer_name');
            $table->string('status')->default('pending'); // pending | signed | paid
            $table->decimal('paid_amount', 10, 2)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index('audit_id');
        });

        Schema::create('warmsignal_exports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('audit_id')->constrained('warmsignal_audits')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('format')->default('csv');
            $table->timestamps();

            $table->index('audit_id');
        });

        Schema::create('warmsignal_audit_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('audit_id')->constrained('warmsignal_audits')->cascadeOnDelete();
            $table->string('event_type');
            $table->text('payload');
            $table->timestamps();

            $table->index('audit_id');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('warmsignal_audit_events');
        Schema::dropIfExists('warmsignal_exports');
        Schema::dropIfExists('warmsignal_pilot_status');
        Schema::dropIfExists('warmsignal_plan_grants');
        Schema::dropIfExists('warmsignal_forgets');
        Schema::dropIfExists('warmsignal_responses');
        Schema::dropIfExists('warmsignal_details');
        Schema::dropIfExists('warmsignal_rules');
        Schema::dropIfExists('warmsignal_tasks');
        Schema::dropIfExists('warmsignal_audits');
    }
};
