<?php

namespace Tests\Unit;

use App\Models\AdCreative;
use App\Models\KeywordMap;
use App\Models\VariationRule;
use App\Services\BriefGenerator;
use Database\Seeders\AdLoopSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BriefGeneratorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        (new AdLoopSeeder())->run();
    }

    private function winner(string $winnerId): AdCreative
    {
        return AdCreative::where('winner_id', $winnerId)->firstOrFail();
    }

    /**
     * PRD "Sample output for default winner W1".
     *
     * Note on variation 5: the PRD's sample row shows the hook "Stop guessing",
     * which its own keyword map classifies as Curiosity, while the variation rule
     * table says "Replace hook with simplicity hook". The rule table is the
     * operative rule, so the hook comes from the Simplicity map ("30-day checklist").
     */
    public function test_default_winner_produces_the_prd_sample_rows(): void
    {
        $briefs = (new BriefGenerator())->generate($this->winner('W1'), 5);

        $expected = [
            [1, 'I tried this for 30 days', '30-day checklist', 'Start today', 'Static image', 'Checklist reset'],
            [2, 'Most people miss this', 'Before/after', 'Try it', 'Static image', 'Curiosity reset'],
            [3, 'I tried this for 30 days', '5-minute routine', 'Join', 'Static image', 'Routine reset'],
            [4, 'I was stuck', '30-day plan', 'Get the reset', 'Static image', 'Plan reset'],
            [5, '30-day checklist', '3 questions', 'Start', 'Static image', 'Question reset'],
        ];

        foreach ($expected as [$number, $hook, $body, $cta, $format, $label]) {
            $row = $briefs[$number - 1];

            $this->assertSame($number, $row['variation_number']);
            $this->assertSame($hook, $row['hook']);
            $this->assertSame($body, $row['body']);
            $this->assertSame($cta, $row['cta']);
            $this->assertSame($format, $row['format']);
            $this->assertSame($label, $row['preview_label']);
        }
    }

    public function test_selected_winner_row_is_used_exactly_as_written(): void
    {
        $winner = $this->winner('W3');

        $briefs = (new BriefGenerator())->generate($winner, 5);

        // Variations 1 and 3 keep the selected hook; variation 2 keeps the selected body.
        $this->assertSame('This changed my mornings', $briefs[0]['hook']);
        $this->assertSame('5-minute routine', $briefs[1]['body']);
        $this->assertSame('This changed my mornings', $briefs[2]['hook']);
        $this->assertSame('UGC-style', $briefs[0]['format']);
    }

    public function test_target_count_above_five_cycles_the_five_rules(): void
    {
        $briefs = (new BriefGenerator())->generate($this->winner('W1'), 20);

        $this->assertCount(20, $briefs);
        $this->assertSame(6, $briefs[5]['variation_number']);
        $this->assertSame('Checklist reset #2', $briefs[5]['preview_label']);
        $this->assertSame('Static image', $briefs[5]['format']);
        $this->assertSame('Carousel', $briefs[6]['format']);
        $this->assertSame('UGC-style', $briefs[7]['format']);
        $this->assertSame('I tried this for 30 days', $briefs[5]['hook']);
        $this->assertSame(20, $briefs[19]['variation_number']);
        $this->assertSame('Question reset #4', $briefs[19]['preview_label']);
    }

    public function test_edits_in_the_rule_library_change_future_packs(): void
    {
        KeywordMap::where('hook_type', 'Curiosity')->where('phrase', 'Most people miss this')
            ->update(['phrase' => 'The step everyone skips']);

        VariationRule::where('variation_number', 2)->update(['cta_rule' => 'See the reset']);

        $briefs = (new BriefGenerator())->generate($this->winner('W1'), 2);

        $this->assertSame('The step everyone skips', $briefs[1]['hook']);
        $this->assertSame('See the reset', $briefs[1]['cta']);
    }
}
