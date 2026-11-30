<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Catalog tables: products, the tool slots each product ships, and the
     * explicit rules the landing and product pages read.
     */
    public function up(): void
    {
        Schema::create('ownpack_products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('kind'); // starter_pack | pilot
            $table->integer('price_cents');
            $table->text('description')->nullable();
            $table->text('system_requirements')->nullable();
            $table->string('installer_file_path')->nullable();
            $table->string('license_type')->default('one_time');
            $table->boolean('is_published')->default(false);
            $table->timestamps();
        });

        Schema::create('ownpack_product_tools', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('ownpack_products')->cascadeOnDelete();
            $table->string('tool_name');
            $table->integer('sort_order')->default(0);
        });

        Schema::create('ownpack_rules', function (Blueprint $table) {
            $table->id();
            $table->string('rule_key')->unique();
            $table->string('rule_value');
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ownpack_rules');
        Schema::dropIfExists('ownpack_product_tools');
        Schema::dropIfExists('ownpack_products');
    }
};
