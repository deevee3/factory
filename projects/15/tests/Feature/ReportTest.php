<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Models\RuleRun;
use App\Models\Suggestion;
use App\Models\User;
use App\Support\DemoData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    private function totalsRow(User $user, ?string $month = null): string
    {
        $query = Suggestion::where('user_id', $user->id);

        if ($month) {
            $query->whereYear('created_at', substr($month, 0, 4))
                ->whereMonth('created_at', substr($month, 5, 2));
        }

        $suggestions = $query->get();

        return sprintf(
            '<tr><td class="number">%d</td><td class="number">%d</td><td class="number">%d</td><td class="number">%d</td><td class="number">%d</td></tr>',
            $suggestions->count(),
            $suggestions->where('status', 'accepted')->count(),
            $suggestions->where('status', 'ignored')->count(),
            $suggestions->where('status', 'open')->count(),
            RuleRun::where('user_id', $user->id)->count(),
        );
    }

    public function test_the_report_totals_and_rule_effectiveness_come_from_stored_rows(): void
    {
        $user = User::factory()->create(['workos_user_id' => 'report_user']);
        DemoData::seed($user);
        Profile::where('user_id', $user->id)->update(['plan' => 'pro', 'import_limit' => null]);

        $this->actingAs($user)->post('/dashboard/run-rules');

        Suggestion::where('user_id', $user->id)->where('signal', 'invoice_overdue')
            ->update(['status' => 'accepted']);
        Suggestion::where('user_id', $user->id)->where('signal', 'newsletter')
            ->update(['status' => 'ignored']);

        $response = $this->actingAs($user)->get('/reports');

        $response->assertOk();
        $response->assertSee('Rule effectiveness');
        $response->assertSee($this->totalsRow($user), false);

        // "Invoice overdue" generated suggestions, some accepted, some ignored:
        // effectiveness is accepted / generated.
        $generated = Suggestion::where('user_id', $user->id)->where('signal', 'invoice_overdue')->count();
        $accepted = Suggestion::where('user_id', $user->id)->where('signal', 'invoice_overdue')->where('status', 'accepted')->count();

        $response->assertSee(
            '<tr><td>Invoice overdue</td><td class="number">'.$generated.'</td><td class="number">'.$accepted.'</td>',
            false,
        );
    }

    public function test_the_month_filter_restricts_the_report_to_one_period(): void
    {
        $user = User::factory()->create(['workos_user_id' => 'report_user']);
        DemoData::seed($user);

        $thisMonth = now()->format('Y-m');
        $twoMonthsAgo = now()->subMonths(2)->format('Y-m');

        Suggestion::create([
            'user_id' => $user->id,
            'signal' => 'newsletter',
            'score' => 0,
            'title' => 'Ignore',
            'body' => 'Old digest from '.$twoMonthsAgo,
            'status' => 'ignored',
            'created_at' => now()->subMonths(2),
        ]);

        $response = $this->actingAs($user)->get('/reports?month='.$twoMonthsAgo);

        $response->assertOk();
        $response->assertSee($this->totalsRow($user, $twoMonthsAgo), false);

        $thisMonthRow = $this->totalsRow($user, $thisMonth);
        $differentMonthRow = $this->totalsRow($user, $twoMonthsAgo);

        $this->assertNotSame($thisMonthRow, $differentMonthRow);
    }
}
