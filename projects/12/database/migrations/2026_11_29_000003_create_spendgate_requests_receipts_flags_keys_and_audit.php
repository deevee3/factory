<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Spend requests, receipts, fraud flags, API keys, and the audit trail.
     * `requests.card_id` is the card label (AGENT-001), constrained to a card
     * of the same team. `requests.status` is the outcome the transaction list
     * filters on: approved | limited | denied.
     */
    public function up(): void
    {
        Schema::create('spendgate_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('spendgate_teams')->cascadeOnDelete();
            $table->string('card_id');
            $table->decimal('amount', 12, 2);
            $table->string('merchant');
            $table->string('merchant_category')->nullable();
            $table->string('purpose')->nullable();
            $table->text('context')->nullable();
            $table->string('decision'); // approve | limit | deny
            $table->integer('score')->default(0);
            $table->decimal('approved_amount', 12, 2)->default(0);
            $table->string('status')->default('approved'); // approved | limited | denied
            $table->timestamps();

            // card_id is the card label, validated against the team's cards by
            // SpendRequestService before a request is stored.
            $table->index(['team_id', 'card_id']);
            $table->index(['team_id', 'created_at']);
            $table->index(['team_id', 'status']);
        });

        Schema::create('spendgate_receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->constrained('spendgate_requests')->cascadeOnDelete();
            $table->string('receipt_number')->unique();
            $table->decimal('amount', 12, 2);
            $table->string('merchant');
            $table->string('purpose')->nullable();
            $table->string('decision');
            $table->timestamp('issued_at');
        });

        Schema::create('spendgate_fraud_flags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->constrained('spendgate_requests')->cascadeOnDelete();
            $table->string('reason');
            $table->string('severity')->default('medium'); // low | medium | high
            $table->boolean('reviewed')->default(false);
            $table->text('note')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('spendgate_api_keys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('spendgate_teams')->cascadeOnDelete();
            // Only the SHA-256 hash is stored; the raw key is shown once when
            // it is generated. `key_prefix` is the identifier shown in the list.
            $table->string('key_hash');
            $table->string('key_prefix');
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('revoked_at')->nullable();
        });

        Schema::create('spendgate_audit_events', function (Blueprint $table) {
            $table->id();
            // Nullable so a rejected API attempt with no identifiable team is
            // still written to the audit trail.
            $table->foreignId('team_id')->nullable()->constrained('spendgate_teams')->cascadeOnDelete();
            $table->string('actor');
            $table->string('action');
            $table->foreignId('request_id')->nullable()->constrained('spendgate_requests')->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['team_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('spendgate_audit_events');
        Schema::dropIfExists('spendgate_api_keys');
        Schema::dropIfExists('spendgate_fraud_flags');
        Schema::dropIfExists('spendgate_receipts');
        Schema::dropIfExists('spendgate_requests');
    }
};
