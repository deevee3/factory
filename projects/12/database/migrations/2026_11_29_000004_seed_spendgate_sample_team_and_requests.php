<?php

use App\Models\Team;
use App\Services\SpendRequestService;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Day-one seed data, run through the real code path so the sample numbers
     * are the engine's actual output rather than hand-written rows: the sample
     * team gets the default rules, keywords, categories, and the AGENT-001
     * card ($500 budget, $200 daily limit, $100 max amount), then the PRD's
     * three sample requests are submitted.
     *
     * Expected outcomes (the PRD's secondary success check):
     *   GitHub Copilot / software / $50  -> approve, score 0, remaining $450
     *   AWS / cloud / $250               -> limit to $100, score 60, remaining $400
     *   GiftCardShop / gift cards / $100 -> deny + fraud flag, score 120,
     *                                      keyword hit 'gift', budget unchanged
     */
    public function up(): void
    {
        $team = Team::sampleTeam();

        if (! $team) {
            return;
        }

        $team->seedDefaults();

        $service = new SpendRequestService();

        foreach ([
            [
                'amount' => 50,
                'merchant' => 'GitHub Copilot',
                'merchant_category' => 'software',
                'purpose' => 'agent tooling',
                'context' => 'Sample request: within budget.',
                'card_id' => 'AGENT-001',
            ],
            [
                'amount' => 250,
                'merchant' => 'AWS',
                'merchant_category' => 'cloud',
                'purpose' => 'agent compute',
                'context' => 'Sample request: over the daily limit.',
                'card_id' => 'AGENT-001',
            ],
            [
                'amount' => 100,
                'merchant' => 'GiftCardShop',
                'merchant_category' => 'gift cards',
                'purpose' => 'misc',
                'context' => 'Sample request: denied category and fraud keyword.',
                'card_id' => 'AGENT-001',
            ],
        ] as $data) {
            $service->submit($team, $data, 'seed');
        }
    }

    /**
     * Reverse the migrations.
     *
     * No-op: the seeded rows live in the tables this migration's down() does
     * not own, and deleting them by hand would also delete a real team's data.
     */
    public function down(): void
    {
        //
    }
};
