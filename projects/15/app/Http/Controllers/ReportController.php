<?php

namespace App\Http\Controllers;

use App\Models\Export;
use App\Models\Rule;
use App\Models\RuleRun;
use App\Models\Suggestion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ReportController extends Controller
{
    /**
     * Suggestion counts, accepted actions, ignored actions, and rule
     * effectiveness — all computed from the stored rows.
     */
    public function index(Request $request): View
    {
        $user = Auth::user();

        $month = $request->query('month'); // e.g. 2026-11

        $query = Suggestion::where('user_id', $user->id);

        if ($month) {
            $query->whereYear('created_at', substr($month, 0, 4))
                ->whereMonth('created_at', substr($month, 5, 2));
        }

        $suggestions = $query->get();

        $ruleStats = [];

        foreach (Rule::where('user_id', $user->id)->orderBy('score', 'desc')->get() as $rule) {
            $forRule = $suggestions->where('rule_id', $rule->id);
            $generated = $forRule->count();
            $accepted = $forRule->where('status', 'accepted')->count();
            $ignored = $forRule->where('status', 'ignored')->count();

            $ruleStats[] = [
                'rule' => $rule,
                'generated' => $generated,
                'accepted' => $accepted,
                'ignored' => $ignored,
                'effectiveness' => $generated > 0 ? round($accepted / $generated * 100) : 0,
            ];
        }

        return view('reports/index', [
            'user' => $user,
            'month' => $month,
            'months' => Suggestion::where('user_id', $user->id)
                ->orderBy('created_at', 'desc')
                ->get()
                ->map(fn (Suggestion $s) => $s->created_at->format('Y-m'))
                ->unique()
                ->values()
                ->all(),
            'total' => $suggestions->count(),
            'accepted' => $suggestions->where('status', 'accepted')->count(),
            'ignored' => $suggestions->where('status', 'ignored')->count(),
            'open' => $suggestions->where('status', 'open')->count(),
            'runs' => RuleRun::where('user_id', $user->id)->count(),
            'ruleStats' => $ruleStats,
        ]);
    }

    /**
     * Download the report as CSV. Pro plan only; the download is audited.
     */
    public function download(): Response|RedirectResponse
    {
        $user = Auth::user();

        if (! $user->isPro()) {
            return redirect()->route('reports.index')
                ->with('error', 'Reports export is a Pro feature. Upgrade to Pro to download the report.');
        }

        $rows = Suggestion::where('user_id', $user->id)->orderBy('score', 'desc')->get();

        Export::create([
            'user_id' => $user->id,
            'file_name' => 'afterthought-report.csv',
            'file_type' => 'csv',
            'rows_exported' => count($rows),
        ]);

        $csv = "created_at,signal,score,title,status\n";

        foreach ($rows as $suggestion) {
            $csv .= implode(',', [
                $suggestion->created_at->toIso8601String(),
                $suggestion->signal,
                $suggestion->score,
                '"'.str_replace('"', '""', $suggestion->title).'"',
                $suggestion->status,
            ])."\n";
        }

        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="afterthought-report.csv"',
        ]);
    }
}
