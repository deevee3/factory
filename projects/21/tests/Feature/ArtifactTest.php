<?php

namespace Tests\Feature;

use App\Models\Artifact;
use App\Models\Order;
use App\Models\User;
use App\Models\Membership;
use App\Models\Signal;
use Tests\TestCase;

class ArtifactTest extends TestCase
{
    private function submit(string $title, array $data): Artifact
    {
        $this->post('/artifacts/create', $data)->assertRedirect();

        return Artifact::where('title', $title)->firstOrFail();
    }

    public function test_a_full_submission_is_scored_from_the_stored_rules(): void
    {
        $this->signInUser('D\'Vaughn');

        $artifact = $this->submit('Hand-cut saddle blanket', [
            'title' => 'Hand-cut saddle blanket',
            'description' => 'Cut with a hand blade, edge left uneven on purpose.',
            'creator_name' => 'D\'Vaughn',
            'situation' => 'cut in the Glenride yard, July, after the rain',
            'imperfections' => 'uneven edge, one tool mark',
            'process_notes' => '18 minutes, two drafts, freehand',
            'scarcity' => 'one-of-one',
            'price' => 240,
        ]);

        $score = $artifact->score();

        $this->assertSame(6, $score->score);
        $this->assertSame('Human-made premium', $score->badge);
        $this->assertSame(3, Signal::where('artifact_id', $artifact->id)->count());
        $this->assertSame(24000, $artifact->price_cents);
        $this->assertSame('listed', $artifact->status);
    }

    public function test_a_partial_submission_lands_on_needs_more_proof(): void
    {
        $this->signInUser('Nate');

        $artifact = $this->submit('Stitched journal cover', [
            'title' => 'Stitched journal cover',
            'creator_name' => 'Nate',
            'situation' => 'stitched at the kitchen table in October',
            'scarcity' => 'one-of-one',
            'price' => 60,
        ]);

        $this->assertSame(2, $artifact->score()->score);
        $this->assertSame('Not enough proof', $artifact->score()->badge);

        $artifact = $this->submit('Drawn gate plan', [
            'title' => 'Drawn gate plan',
            'creator_name' => 'Nate',
            'situation' => 'drawn in the shop, November',
            'imperfections' => 'pencil smudge on the hinge line',
            'scarcity' => 'one-of-one',
            'price' => 90,
        ]);

        $this->assertSame(4, $artifact->score()->score);
        $this->assertSame('Human-made, needs more proof', $artifact->score()->badge);
    }

    public function test_editing_an_artifact_recomputes_the_score(): void
    {
        $user = $this->signInUser('D\'Vaughn');

        $artifact = $this->submit('Rope loom frame', [
            'title' => 'Rope loom frame',
            'creator_name' => 'D\'Vaughn',
            'situation' => 'built in the Glenride yard',
            'scarcity' => 'one-of-one',
            'price' => 100,
        ]);

        $this->assertSame(2, $artifact->score()->score);

        $this->put('/artifacts/'.$artifact->id, [
            'title' => 'Rope loom frame (second pass)',
            'creator_name' => 'D\'Vaughn',
            'situation' => 'built in the Glenride yard',
            'scarcity' => 'one-of-one',
            'imperfections' => 'chisel gouge, uneven left joint',
            'price' => 120,
        ])->assertRedirect();

        $artifact = Artifact::find($artifact->id);

        $this->assertSame(4, $artifact->score()->score);
        $this->assertSame('Human-made, needs more proof', $artifact->score()->badge);
    }

    public function test_only_the_owner_can_edit_or_delete_an_artifact(): void
    {
        $owner = $this->signInUser('D\'Vaughn');

        $artifact = $this->submit('Owner-only artifact', [
            'title' => 'Owner-only artifact',
            'creator_name' => 'D\'Vaughn',
            'situation' => 'made at home',
            'price' => 40,
        ]);

        $this->signInUser('Someone else');

        $this->get('/artifacts/'.$artifact->id.'/edit')->assertStatus(403);
        $this->delete('/artifacts/'.$artifact->id)->assertStatus(403);

        $this->actingAs($owner);
        $this->delete('/artifacts/'.$artifact->id)->assertRedirect();

        $this->assertNull(Artifact::find($artifact->id));
    }

    public function test_guests_cannot_submit_or_delete_artifacts(): void
    {
        $this->post('/artifacts/create', ['title' => 'Nope', 'creator_name' => 'Ghost'])->assertRedirect('/login');
        $this->get('/artifacts/create')->assertRedirect('/login');
    }

    public function test_the_full_provenance_packet_is_a_pro_collector_feature(): void
    {
        $artifact = Artifact::where('title', 'Glenride camel mark')->firstOrFail();

        $free = $this->signInUser('Free visitor');
        Membership::updateOrCreate(['user_id' => $free->id], ['plan' => Membership::PLAN_FREE, 'status' => Membership::STATUS_FREE]);

        $response = $this->get('/artifacts/'.$artifact->id);
        $response->assertSee('is for Pro Collector members');
        $response->assertDontSee('uneven line, ink bleed at the hump');

        $pro = $this->signInUser('Pro Collector');
        Membership::updateOrCreate(['user_id' => $pro->id], ['plan' => Membership::PLAN_PRO, 'status' => Membership::STATUS_ACTIVE]);

        $response = $this->get('/artifacts/'.$artifact->id);
        $response->assertSee('uneven line, ink bleed at the hump');
    }

    public function test_claiming_an_ai_generated_template_pulls_the_score_down(): void
    {
        $this->signInUser('Nate');

        $artifact = $this->submit('Stock photo print', [
            'title' => 'Stock photo print',
            'creator_name' => 'Nate',
            'situation' => 'printed from an AI-generated template at the shop',
            'scarcity' => 'one-of-one',
            'price' => 30,
        ]);

        // creator context +1, scarcity +1, AI suspicion -2.
        $this->assertSame(0, $artifact->score()->score);
        $this->assertSame('Not enough proof', $artifact->score()->badge);
    }

    public function test_deleting_an_artifact_keeps_its_orders_on_the_record(): void
    {
        $owner = $this->signInUser('D\'Vaughn');

        $artifact = $this->submit('Fence post carving', [
            'title' => 'Fence post carving',
            'creator_name' => 'D\'Vaughn',
            'situation' => 'carved at the Glenride yard',
            'imperfections' => 'chisel gouge, uneven shoulder',
            'price' => 80,
        ]);

        $buyer = User::create([
            'name' => 'Buyer',
            'email' => 'buyer@example.com',
            'workos_user_id' => 'user_test_buyer',
        ]);

        Order::create([
            'artifact_id' => $artifact->id,
            'buyer_id' => $buyer->id,
            'amount_cents' => 8000,
            'status' => Order::STATUS_PAID,
        ]);

        $this->delete('/artifacts/'.$artifact->id)->assertRedirect('/creator');

        $order = Order::where('buyer_id', $buyer->id)->firstOrFail();

        $this->assertNull($order->artifact_id, 'the artifact is gone, the purchase record is not');

        $this->actingAs($buyer);
        $this->get('/billing')
            ->assertSee('withdrawn artifact')
            ->assertSee('$80.00')
            ->assertSee(Order::STATUS_PAID);
    }
}
