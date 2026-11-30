<?php

namespace App\Http\Controllers;

use App\Models\ExportLog;
use App\Models\SavedItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class SavedItemController extends Controller
{
    /**
     * Saved Items: the cards the user kept, newest first.
     */
    public function index(Request $request): View
    {
        $saved = SavedItem::where('user_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->with('item')
            ->get();

        return view('saved', [
            'saved' => $saved,
            'isPilot' => $request->user()->isPilot(),
        ]);
    }

    /**
     * Remove one saved card.
     */
    public function destroy(Request $request, SavedItem $saved): RedirectResponse
    {
        if ($saved->user_id !== $request->user()->id) {
            abort(403, 'That saved card belongs to another account.');
        }

        $saved->delete();

        return redirect(route('saved'))->with('status', 'Removed from your saved cards.');
    }

    /**
     * Export saved cards as CSV or JSON — a Pilot-plan feature. The export
     * is logged in serendipity_export_logs.
     */
    public function export(Request $request): Response|RedirectResponse
    {
        $user = $request->user();

        if (! $user->isPilot()) {
            return redirect(route('billing'))
                ->with('error', 'Export is part of the Pilot plan. Subscribe for $5/mo to export your saved cards.');
        }

        $format = $request->query('format', 'csv') === 'json' ? 'json' : 'csv';

        $saved = SavedItem::where('user_id', $user->id)
            ->orderBy('created_at')
            ->with('item')
            ->get();

        ExportLog::create([
            'user_id' => $user->id,
            'export_type' => 'saved_items',
            'created_at' => now(),
        ]);

        if ($format === 'json') {
            $body = json_encode(array_map(fn (SavedItem $row) => [
                'category' => $row->item?->category,
                'title' => $row->item?->title,
                'description' => $row->item?->description,
                'why_unexpected' => $row->item?->why_unexpected,
                'saved_at' => $row->created_at?->toIso8601String(),
            ], $saved->all()));

            return response($body, 200, ['Content-Type' => 'application/json']);
        }

        $rows = ['category,title,description,why_unexpected,saved_at'];

        foreach ($saved as $row) {
            $rows[] = implode(',', array_map(
                fn ($value) => '"'.str_replace('"', '""', (string) $value).'"',
                [
                    $row->item?->category,
                    $row->item?->title,
                    $row->item?->description,
                    $row->item?->why_unexpected,
                    $row->created_at?->toDateString(),
                ],
            ));
        }

        return response(implode("\n", $rows), 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="stumble-deck-saved.csv"',
        ]);
    }
}
