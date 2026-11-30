<?php

use App\Models\GearIssue;
use App\Models\MarketPrice;
use App\Models\Trip;
use App\Services\RuleEngine;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Day-one sample data from the PRD: three trips with no owner (public
     * sample trips the landing page reads without login), their gear issue and
     * market price entries, and the recommendations the rule engine produces
     * from them. The landing page and the tests read exactly these rows, so the
     * sample recommendations shown in the PRD are produced by the real engine,
     * not hard-coded text.
     */
    public function up(): void
    {
        $samples = [
            [
                'trip_date' => '2026-06-04',
                'location' => 'Harbor A',
                'weather' => 'clear',
                'catch_count' => 22,
                'gear_issue_type' => null,
                'market_price' => 14,
                'notes' => 'Seed sample trip 1 (Harbor Lobster Co-op).',
            ],
            [
                'trip_date' => '2026-06-06',
                'location' => 'Harbor B',
                'weather' => 'rain_wind',
                'catch_count' => 8,
                'gear_issue_type' => 'trap_leak',
                'market_price' => 7,
                'notes' => 'Seed sample trip 2: trap leak found on the way back.',
            ],
            [
                'trip_date' => '2026-06-08',
                'location' => 'Harbor A',
                'weather' => 'clear',
                'catch_count' => 18,
                'gear_issue_type' => 'bait_shortage',
                'market_price' => 13,
                'notes' => 'Seed sample trip 3: bait ran short mid-trip.',
            ],
        ];

        foreach ($samples as $sample) {
            $trip = Trip::create($sample);

            if ($sample['gear_issue_type']) {
                GearIssue::create([
                    'trip_id' => $trip->id,
                    'issue_type' => $sample['gear_issue_type'],
                    'severity' => 'high',
                    'notes' => 'Logged from the seed sample trip.',
                ]);
            }

            MarketPrice::create([
                'trip_id' => $trip->id,
                'price_per_lb' => $sample['market_price'],
                'source_note' => 'Dock price, seed sample',
                'recorded_at' => now(),
            ]);

            (new RuleEngine())->runForTrip($trip);
        }
    }

    /**
     * Reverse the migrations.
     *
     * The seed rows are ordinary rows in the app tables, so dropping the tables
     * in the earlier migrations removes them; nothing to do here.
     */
    public function down(): void
    {
        //
    }
};
