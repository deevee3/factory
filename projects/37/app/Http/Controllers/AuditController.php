<?php

namespace App\Http\Controllers;

use App\Models\AuditEvent;
use App\Models\Team;
use App\Models\User;
use App\Services\ActionTrail;
use App\Services\Workspace;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class AuditController
{
    public function __construct(
        private ActionTrail $trail,
        private Workspace $workspace,
    ) {
    }

    /*
     * GET /audit — the audit trail page, filtered server-side by team,
     * date, status, reversibility and user.
     */
    public function index(Request $request): View
    {
        $team = $this->workspace->current($request);
        $filters = $this->filters($request, $team);

        return view('audit/index', [
            'team' => $team,
            'teams' => $request->user()->teams(),
            'events' => $this->query($team, $filters)->get(),
            'filters' => $filters,
        ]);
    }

    /*
     * GET /undo-ledger/audit — the same filtered trail as JSON.
     */
    public function api(Request $request)
    {
        $team = $this->workspace->current($request);
        $filters = $this->filters($request, $team);

        return response()->json([
            'team' => $team->name,
            'filters' => $filters,
            'events' => $this->query($team, $filters)->get()->map(fn (AuditEvent $event) => [
                'id' => $event->id,
                'action_id' => $event->action_id,
                'event_type' => $event->event_type,
                'user' => $event->user?->email,
                'status_before' => $event->status_before,
                'status_after' => $event->status_after,
                'reason' => $event->reason,
                'created_at' => $event->created_at->toIso8601String(),
            ]),
        ]);
    }

    /*
     * GET /undo-ledger/audit/export — CSV of the trail, paid teams only.
     * The export itself is recorded in the trail.
     */
    public function export(Request $request): Response
    {
        $team = $this->workspace->current($request);

        if (! $team->isPaid()) {
            abort(403, 'CSV export is part of the Team pilot plan. Subscribe from the billing page to export the audit trail.');
        }

        $filters = $this->filters($request, $team);
        $events = $this->query($team, $filters)->get();

        $this->trail->audit(null, $team, 'export', $request->user(), $team->plan, $team->plan,
            'Audit trail exported as CSV ('.count($events).' rows)');

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "id,action_id,event_type,user,status_before,status_after,reason,created_at\n");

        foreach ($events as $event) {
            fwrite($handle, implode(',', [
                $event->id,
                $event->action_id ?? '',
                $event->event_type,
                $event->user?->email ?? '',
                $event->status_before ?? '',
                $event->status_after ?? '',
                '"'.str_replace('"', '""', (string) $event->reason).'"',
                $event->created_at->toIso8601String(),
            ])."
");
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="undo-ledger-audit.csv"',
        ]);
    }

    private function filters(Request $request, Team $team): array
    {
        return [
            'team' => $team->id,
            'status' => trim((string) $request->query('status', '')),
            'reversible' => trim((string) $request->query('reversible', '')),
            'user' => trim((string) $request->query('user', '')),
            'from' => trim((string) $request->query('from', '')),
            'to' => trim((string) $request->query('to', '')),
        ];
    }

    private function query(Team $team, array $filters)
    {
        $query = AuditEvent::query()->where('team_id', $team->id);

        if ($filters['status'] !== '') {
            $query->where('status_after', $filters['status']);
        }

        if ($filters['reversible'] !== '') {
            $reversible = $filters['reversible'] === 'yes' ? 1 : 0;

            $query->whereExists(function ($exists) use ($reversible) {
                $exists->select(1)
                    ->from('undo_ledger_actions')
                    ->whereColumn('undo_ledger_actions.id', 'undo_ledger_audit_events.action_id')
                    ->where('reversible', $reversible);
            });
        }

        if ($filters['user'] !== '') {
            $user = User::query()
                ->where('email', $filters['user'])
                ->orWhere('name', $filters['user'])
                ->first();

            $query->where('user_id', $user?->id ?? -1);
        }

        if ($filters['from'] !== '') {
            $query->whereDate('created_at', '>=', $filters['from']);
        }

        if ($filters['to'] !== '') {
            $query->whereDate('created_at', '<=', $filters['to']);
        }

        return $query->orderBy('id');
    }
}
