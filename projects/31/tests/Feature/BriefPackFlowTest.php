<?php

namespace Tests\Feature;

use App\Models\AdCreative;
use App\Models\Brief;
use App\Models\BriefPack;
use App\Models\CaseStudy;
use App\Models\Export;
use App\Models\Product;
use App\Models\Rule;
use App\Models\User;
use Database\Seeders\AdLoopSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BriefPackFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        (new AdLoopSeeder())->run();

        $this->user = User::create([
            'name' => 'Flow Operator',
            'email' => 'flow@example.com',
            'workos_id' => 'workos_flow',
        ]);
    }

    private function winner(): AdCreative
    {
        return AdCreative::where('winner_id', 'W1')->firstOrFail();
    }

    public function test_pasted_ad_rows_are_validated_and_saved(): void
    {
        $response = $this->actingAs($this->user)->post('/import', [
            'account_name' => 'Reynard meta export',
            'source' => 'csv_paste',
            'csv' => "hook,body,cta,format,active_days\n"
                ."I tried this for 30 days,Before/after,Start today,Static image,64\n"
                ."Stop guessing,30-day checklist,Get the reset,Carousel,71",
        ]);

        $response->assertRedirect('/import');
        $response->assertSessionHas('status');

        $this->assertSame(2, AdCreative::where('user_id', $this->user->id)->count());
        $this->assertSame(1, \App\Models\AdAccount::where('user_id', $this->user->id)->count());
    }

    public function test_invalid_import_rows_are_rejected_with_a_clear_error(): void
    {
        $response = $this->actingAs($this->user)->post('/import', [
            'account_name' => 'Bad export',
            'source' => 'csv_paste',
            'csv' => "hook,body,cta\nI tried this for 30 days,,Start today",
        ]);

        $response->assertRedirect('/import');
        $response->assertSessionHas('error', 'Row 1: hook and body are required.');

        $this->assertSame(0, AdCreative::where('user_id', $this->user->id)->count());
    }

    public function test_clear_removes_imported_rows_and_keeps_seeded_winners(): void
    {
        $this->actingAs($this->user)->post('/import', [
            'account_name' => 'Reynard meta export',
            'source' => 'csv_paste',
            'csv' => "hook,body,cta\nI tried this for 30 days,Before/after,Start today",
        ]);

        $this->actingAs($this->user)->post('/import/clear');

        $this->assertSame(0, AdCreative::where('user_id', $this->user->id)->count());
        $this->assertSame(5, AdCreative::whereNull('user_id')->count());
    }

    public function test_a_free_plan_can_save_one_product_and_no_more(): void
    {
        $response = $this->actingAs($this->user)->post('/products', [
            'name' => "Reynard's 30-Day Ruck Reset",
            'price' => 19,
        ]);

        $response->assertRedirect('/briefs/new');
        $response->assertSessionHas('status');
        $this->assertSame(1, Product::where('user_id', $this->user->id)->count());

        $response = $this->actingAs($this->user)->post('/products', [
            'name' => 'Draft bundle',
            'price' => 45,
        ]);

        $response->assertRedirect('/briefs/new');
        $response->assertSessionHas('error');
        $this->assertSame(1, Product::where('user_id', $this->user->id)->count());
    }

    public function test_generating_a_pack_stores_the_briefs(): void
    {
        $response = $this->actingAs($this->user)->post('/briefs/generate', [
            'product_id' => \App\Models\Product::where('user_id', null)->first()->id,
            'winner_id' => $this->winner()->id,
            'target_count' => 5,
        ]);

        $pack = BriefPack::where('user_id', $this->user->id)->first();

        $this->assertNotNull($pack);
        $response->assertRedirect(route('packs.show', $pack));
        $this->assertSame(5, Brief::where('pack_id', $pack->id)->count());
        $this->assertSame('generated', $pack->status);
    }

    public function test_plan_limits_block_more_variations_than_the_plan_unlocks(): void
    {
        $response = $this->actingAs($this->user)->post('/briefs/generate', [
            'winner_id' => $this->winner()->id,
            'target_count' => 20,
        ]);

        $response->assertRedirect('/briefs/new');
        $response->assertSessionHas('error');

        $this->assertSame(0, BriefPack::where('user_id', $this->user->id)->count());
    }

    public function test_a_paid_plan_unlocks_20_variations(): void
    {
        $this->user->update(['plan' => 'starter', 'weekly_target' => 20]);

        $response = $this->actingAs($this->user)->post('/briefs/generate', [
            'winner_id' => $this->winner()->id,
            'target_count' => 20,
        ]);

        $pack = BriefPack::where('user_id', $this->user->id)->first();

        $response->assertRedirect(route('packs.show', $pack));
        $this->assertSame(20, Brief::where('pack_id', $pack->id)->count());
    }

    public function test_downloading_an_export_writes_a_file_and_records_history(): void
    {
        $this->actingAs($this->user)->post('/briefs/generate', [
            'winner_id' => $this->winner()->id,
            'target_count' => 5,
        ]);

        $pack = BriefPack::where('user_id', $this->user->id)->first();

        $response = $this->actingAs($this->user)->post('/packs/'.$pack->id.'/download', [
            'format' => 'csv',
        ]);

        $response->assertOk();
        $this->assertStringStartsWith('text/csv', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('variation_number,hook,body,cta,format,preview_label', $response->getContent());

        $fileName = 'adloop-pack-'.$pack->id.'-csv.csv';

        $this->assertTrue(Storage::disk('public')->exists('exports/'.$fileName));

        $export = Export::where('pack_id', $pack->id)->first();
        $this->assertNotNull($export);
        $this->assertSame($fileName, $export->file_name);
        $this->assertSame('exported', $pack->fresh()->status);
    }

    public function test_weekly_pipeline_creates_a_pack_at_the_plan_target_and_enforces_the_weekly_cap(): void
    {
        $this->actingAs($this->user)->post('/weekly/generate', []);

        $pack = BriefPack::where('user_id', $this->user->id)->first();

        $this->assertNotNull($pack);
        $this->assertSame(5, $pack->target_count);

        $response = $this->actingAs($this->user)->post('/weekly/generate', []);

        $response->assertRedirect('/weekly');
        $response->assertSessionHas('error');
        $this->assertSame(1, BriefPack::where('user_id', $this->user->id)->count());
    }

    public function test_editing_a_rule_changes_the_next_generated_pack(): void
    {
        Rule::where('rule_type', 'winner_selection')->where('key', 'default_winner')
            ->update(['value' => 'W3: "This changed my mornings"']);

        \App\Models\KeywordMap::where('hook_type', 'Curiosity')->update(['phrase' => 'Nobody checks this']);

        $this->actingAs($this->user)->post('/briefs/generate', [
            'winner_id' => $this->winner()->id,
            'target_count' => 2,
        ]);

        $pack = BriefPack::where('user_id', $this->user->id)->first();
        $briefs = Brief::where('pack_id', $pack->id)->orderBy('variation_number')->get();

        $this->assertSame('Nobody checks this', $briefs[1]->hook);
    }

    public function test_case_study_pack_saves_render_path_and_exports(): void
    {
        $this->actingAs($this->user)->post('/briefs/generate', [
            'winner_id' => $this->winner()->id,
            'target_count' => 5,
        ]);

        $pack = BriefPack::where('user_id', $this->user->id)->first();

        $response = $this->actingAs($this->user)->post('/case-studies', [
            'pack_id' => $pack->id,
            'brand_name' => "Reynard's",
            'render_path' => 'Motion Bot',
            'pilot_status' => 'pilot',
        ]);

        $response->assertRedirect('/case-studies');
        $response->assertSessionHas('status');

        $study = CaseStudy::where('pack_id', $pack->id)->first();
        $this->assertNotNull($study);
        $this->assertSame('Motion Bot', $study->render_path);

        $export = $this->actingAs($this->user)->get('/case-studies/'.$study->id.'/export');

        $export->assertOk();
        $this->assertStringContainsString('"render_path": "Motion Bot"', $export->getContent());
        $this->assertStringContainsString('M4 Phase 1 is not verified live', $export->getContent());
    }

    public function test_deleting_a_pack_removes_its_briefs(): void
    {
        $this->actingAs($this->user)->post('/briefs/generate', [
            'winner_id' => $this->winner()->id,
            'target_count' => 5,
        ]);

        $pack = BriefPack::where('user_id', $this->user->id)->first();

        $this->actingAs($this->user)->delete('/packs/'.$pack->id);

        $this->assertSame(0, BriefPack::where('user_id', $this->user->id)->count());
        $this->assertSame(0, Brief::where('pack_id', $pack->id)->count());
    }
}
