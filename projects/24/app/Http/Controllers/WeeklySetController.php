<?php

namespace App\Http\Controllers;

use App\Models\ExportLog;
use App\Models\WeeklySet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class WeeklySetController extends Controller
{
    /**
     * Weekly Card Sets. Everyone sees the list; only Pilot users can open
     * and export a set.
     */
    public function index(Request $request): View
    {
        $sets = WeeklySet::orderByDesc('week_start')->get();

        return view('weekly', [
            'sets' => $sets,
            'isPilot' => $request->user()->isPilot(),
        ]);
    }

    public function show(Request $request, WeeklySet $set): View
    {
        return view('weekly_show', [
            'set' => $set,
            'items' => $set->items()->get(),
            'isPilot' => $request->user()->isPilot(),
        ]);
    }

    /**
     * Export a weekly card set as CSV or JSON — Pilot plan only.
     */
    public function export(Request $request, WeeklySet $set): Response|RedirectResponse
    {
        $user = $request->user();

        if (! $user->isPilot()) {
            return redirect(route('billing'))
                ->with('error', 'Weekly card set export is part of the Pilot plan. Subscribe for $5/mo.');
        }

        $format = $request->query('format', 'csv') === 'json' ? 'json' : 'csv';

        $items = $set->items()->get();

        ExportLog::create([
            'user_id' => $user->id,
            'export_type' => 'weekly_set',
            'created_at' => now(),
        ]);

        if ($format === 'json') {
            $body = json_encode([
                'set' => $set->title,
                'week_start' => $set->week_start?->toDateString(),
                'cards' => array_map(fn ($item) => [
                    'category' => $item->category,
                    'title' => $item->title,
                    'description' => $item->description,
                    'why_unexpected' => $item->why_unexpected,
                ], $items->all()),
            ]);

            return response($body, 200, ['Content-Type' => 'application/json']);
        }

        $rows = ['category,title,description,why_unexpected'];

        foreach ($items as $item) {
            $rows[] = implode(',', array_map(
                fn ($value) => '"'.str_replace('"', '""', (string) $value).'"',
                [$item->category, $item->title, $item->description, $item->why_unexpected],
            ));
        }

        return response(implode("\n", $rows), 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="stumble-deck-weekly-set.csv"',
        ]);
    }
}
