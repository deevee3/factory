<?php

namespace Database\Seeders;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * App configuration and license email templates, both kept in the shared
     * database so an admin can change them without touching .env.
     */
    public function up(): void
    {
        Schema::create('ownpack_settings', function (Blueprint $table) {
            $table->id();
            $table->string('setting_key')->unique();
            $table->text('setting_value')->nullable();
            $table->timestamp('updated_at')->nullable();
        });

        Schema::create('ownpack_email_templates', function (Blueprint $table) {
            $table->id();
            $table->string('template_key')->unique();
            $table->string('subject');
            $table->text('body');
            $table->timestamp('updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ownpack_email_templates');
        Schema::dropIfExists('ownpack_settings');
    }
};
