<?php

namespace App\Http\Controllers;

use App\Models\Action;
use App\Models\CheckIn;
use App\Models\Summary;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ExportController extends Controller
{
    /**
     * The export page: what the CSV contains and the download button.
     * Export is a Pilot-plan feature.
     */
    public function show(Request $request): View
    {
        return view('export', [
            'couple' => $request->user()->couple,
            'canExport' => $request->user()->isPilot(),
        ]);
    }

    /**
     * Download a plain-text CSV of check-ins, actions and summaries written
     * from the stored app data.
     */
    public function csv(Request $request): Response
    {
        $couple = $request->user()->couple;

        if (! $couple || ! $request->user()->isPilot()) {
            return response('Export is part of the Pilot plan. Subscribe from the billing page.', 403);
        }

        $header = [
            'kind', 'couple_id', 'day', 'partner', 'mood', 'stress', 'concern', 'need',
            'action_type', 'action_text', 'due_date', 'status', 'completed_at', 'reflection',
            'summary_type', 'week_start', 'week_end', 'relationship_score', 'review_status', 'summary_text',
        ];

        $lines = [implode(',', $header)];

        foreach (CheckIn::where('couple_id', $couple->id)->orderBy('day')->get() as $checkIn) {
            $lines[] = $this->row([
                'check_in', $couple->id, $checkIn->day->toDateString(), $checkIn->partner,
                $checkIn->mood, $checkIn->stress, $checkIn->concern, $checkIn->need,
            ]);
        }

        foreach (Action::where('couple_id', $couple->id)->orderBy('created_at')->get() as $action) {
            $lines[] = $this->row([
                'action', $couple->id, '', '', '', '', '', '',
                $action->action_type, $action->action_text,
                $action->due_date ? $action->due_date->toDateString() : '',
                $action->status,
                $action->completed_at ? $action->completed_at->toDateString() : '',
                $action->reflection,
            ]);
        }

        foreach (Summary::where('couple_id', $couple->id)->orderBy('week_start')->get() as $summary) {
            $lines[] = $this->row([
                'summary', $couple->id, '', '', '', '', '', '', '', '', '', '', '', '',
                $summary->type, $summary->week_start->toDateString(), $summary->week_end->toDateString(),
                $summary->relationship_score, $summary->review_status, $summary->summary_text,
            ]);
        }

        return new Response(implode("\n", $lines)."\n", 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="tether-export.csv"',
        ]);
    }

    /**
     * Quote every field and pad the row to the header width.
     */
    private function row(array $values): string
    {
        $values = array_pad($values, 20, '');

        return implode(',', array_map(
            fn ($value) => '"'.str_replace('"', '""', (string) $value).'"',
            $values
        ));
    }
}
