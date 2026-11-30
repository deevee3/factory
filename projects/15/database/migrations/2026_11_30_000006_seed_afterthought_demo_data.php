<?php

use App\Models\User;
use App\Support\DemoData;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Seeds the PRD sample data (meetings, unread emails, open tasks, deadlines,
     * rules and the keyword map) for a demo identity, so the landing page can
     * show a real preview from the database before anyone signs in. Each signed-in
     * user gets their own copy of the same rows on first sign-in (AuthController)
     * or from "Reset demo data" in Settings.
     */
    public function up(): void
    {
        $demo = User::firstOrCreate(
            ['email' => 'demo@afterthought.app'],
            [
                'name' => 'Demo preview',
                'workos_user_id' => null,
            ],
        );

        DemoData::seed($demo);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
