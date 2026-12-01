<?php

namespace App\Http\Controllers;

use App\Models\ContentType;
use App\Models\FocusSession;
use App\Models\PackItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class HistoryController extends Controller
{
    /**
     * Session history: saved sessions, filtered by content type and date.
     */
    public function index(Request $request): View
    {
        $filters = $this->validateFilters($request);

        return view('history', [
            'sessions' => $this->filteredSessions($request, $filters),
            'contentTypes' => ContentType::list(),
            'filters' => $filters,
        ]);
    }

    /**
     * Delete a session row from the shared database.
     */
    public function destroy(Request $request, FocusSession $session): RedirectResponse
    {
        if ($session->user_id !== $request->user()->id) {
            abort(404);
        }

        $session->delete();

        return redirect()->route('history')
            ->with('status', 'Session deleted.');
    }

    /**
     * CSV export of the filtered history — part of the paid pack.
     */
    public function export(Request $request): Response|RedirectResponse
    {
        $user = $request->user();

        if (! $user->hasPack()) {
            return redirect()->route('pack')
                ->with('error', 'Export is part of the Finish-a-book pack. Buy the pack on the Billing page to export your history.');
        }

        $filters = $this->validateFilters($request);
        $sessions = $this->filteredSessions($request, $filters);

        $rows = [['id', 'content_type', 'duration_seconds', 'elapsed_seconds', 'distraction_count', 'completed', 'reflection', 'started_at', 'ended_at', 'pack_item']];

        foreach ($sessions as $session) {
            $rows[] = [
                $session->id,
                $session->contentTypeName(),
                $session->duration_seconds,
                $session->elapsedSeconds(),
                $session->distraction_count,
                $session->completed ? 'yes' : 'no',
                $session->reflection ?? '',
                $session->started_at->toIso8601String(),
                $session->ended_at?->toIso8601String() ?? '',
                $session->pack_item_id
                    ? (PackItem::find($session->pack_item_id)?->title ?? '')
                    : '',
            ];
        }

        $csv = implode("\n", array_map(
            fn (array $row) => implode(',', array_map(
                fn ($value) => '"'.str_replace('"', '""', (string) $value).'"',
                $row,
            )),
            $rows,
        ));

        return new Response($csv, 200, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="still-here-sessions.csv"',
        ]);
    }

    protected function validateFilters(Request $request): array
    {
        $validated = $request->validate([
            'content_type' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        return [
            'content_type' => $validated['content_type'] ?? null,
            'from' => $validated['from'] ?? null,
            'to' => $validated['to'] ?? null,
        ];
    }

    protected function filteredSessions(Request $request, array $filters)
    {
        $query = FocusSession::where('user_id', $request->user()->id);

        if ($filters['content_type']) {
            $query->where('content_type_id', $filters['content_type']);
        }

        if ($filters['from']) {
            $query->where('started_at', '>=', Carbon::parse($filters['from'])->startOfDay());
        }

        if ($filters['to']) {
            $query->where('started_at', '<=', Carbon::parse($filters['to'])->endOfDay());
        }

        return $query->orderBy('started_at', 'desc')->get();
    }
}
