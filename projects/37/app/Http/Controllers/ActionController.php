<?php

namespace App\Http\Controllers;

use App\Models\Action;
use App\Models\AuditEvent;
use App\Models\Team;
use App\Services\ActionTrail;
use App\Services\UndoRules;
use App\Services\Workspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActionController
{
    public function __construct(
        private ActionTrail $trail,
        private UndoRules $rules,
        private Workspace $workspace,
    ) {
    }

    /*
     * Dashboard: the action timeline the user needs to see within the first
     * minute — pending proposals, executed actions, undone actions, and the
     * executed-but-irreversible ones with their block reason.
     */
    public function dashboard(Request $request): View
    {
        $team = $this->workspace->current($request);
        $actions = $team->actions()->orderBy('id')->get();

        return view('dashboard', [
            'team' => $team,
            'teams' => $request->user()->teams(),
            'actions' => $actions,
            'pending' => $actions->filter(fn (Action $a) => $a->status === 'proposed'),
            'executed' => $actions->filter(fn (Action $a) => $a->status === 'executed'),
            'undone' => $actions->filter(fn (Action $a) => $a->status === 'undone'),
            'blocked' => $actions->filter(fn (Action $a) => $a->status === 'executed' && ! $a->reversible),
            'recentEvents' => AuditEvent::query()
                ->where('team_id', $team->id)
                ->orderBy('id', 'desc')
                ->limit(8)
                ->get(),
        ]);
    }

    /*
     * Action timeline: every action for the current team, filtered
     * server-side by status, reversibility and search text.
     */
    public function index(Request $request): View
    {
        $team = $this->workspace->current($request);

        $query = Action::query()->where('team_id', $team->id);

        if (($status = trim((string) $request->query('status', ''))) !== '') {
            $query->where('status', $status);
        }

        if (($reversible = trim((string) $request->query('reversible', ''))) !== '') {
            $query->where('reversible', $reversible === 'yes' ? 1 : 0);
        }

        if (($search = trim((string) $request->query('q', ''))) !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('intent', 'like', '%'.$search.'%')
                  ->orWhere('target', 'like', '%'.$search.'%')
                  ->orWhere('expected_effect', 'like', '%'.$search.'%');
            });
        }

        return view('actions/index', [
            'team' => $team,
            'teams' => $request->user()->teams(),
            'actions' => $query->orderBy('id')->get(),
            'filters' => [
                'status' => trim((string) $request->query('status', '')),
                'reversible' => trim((string) $request->query('reversible', '')),
                'q' => trim((string) $request->query('q', '')),
            ],
        ]);
    }

    /*
     * Action detail: the record, its effect preview, the undo rule that
     * applies, and the audit events.
     */
    public function show(Request $request, int $id): View
    {
        $action = $this->findAction($request, $id);

        return view('actions/show', [
            'team' => $this->workspace->current($request),
            'teams' => $request->user()->teams(),
            'action' => $action,
            'rule' => $this->rules->resolveRule($action->action_type, $action->team),
        ]);
    }

    /*
     * Undo confirmation: effect preview and the undo reason before the
     * Execute or Undo button is confirmed.
     */
    public function confirm(Request $request, int $id): View
    {
        $action = $this->findAction($request, $id);

        return view('actions/confirm', [
            'team' => $this->workspace->current($request),
            'teams' => $request->user()->teams(),
            'action' => $action,
            'rule' => $this->rules->resolveRule($action->action_type, $action->team),
        ]);
    }

    /*
     * POST /undo-ledger/actions — create an action from the dashboard or the
     * landing page's "Start sample action" button.
     */
    public function store(Request $request): RedirectResponse
    {
        $team = $this->workspace->current($request);

        $validated = $request->validate([
            'action_type' => ['required', 'string', 'max:64'],
            'intent' => ['required', 'string', 'max:255'],
            'target' => ['required', 'string', 'max:255'],
            'expected_effect' => ['required', 'string', 'max:255'],
        ]);

        $action = $this->trail->create($team, $validated, $request->user(), 'dashboard');

        return redirect()->route('actions.show', $action->id)
            ->with('status', 'Action recorded: '.$action->intent);
    }

    /*
     * PUT /actions/{id} — edit a proposed action. Executed and undone actions
     * are not editable.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $action = $this->findAction($request, $id);

        $validated = $request->validate([
            'intent' => ['required', 'string', 'max:255'],
            'target' => ['required', 'string', 'max:255'],
            'expected_effect' => ['required', 'string', 'max:255'],
        ]);

        $result = $this->trail->update($action, $validated, $request->user());

        return redirect()->route('actions.show', $action->id)
            ->with($result['ok'] ? 'status' : 'error', $result['message']);
    }

    /*
     * POST /undo-ledger/actions/{id}/execute — apply the effect.
     */
    public function execute(Request $request, int $id): RedirectResponse
    {
        $action = $this->findAction($request, $id);
        $result = $this->trail->execute($action, $request->user());

        return redirect()->route('actions.show', $action->id)
            ->with($result['ok'] ? 'status' : 'error', $result['message']);
    }

    /*
     * POST /undo-ledger/actions/{id}/undo — apply the undo rule, or block it
     * and record the reason in the audit trail.
     */
    public function undo(Request $request, int $id): RedirectResponse
    {
        $action = $this->findAction($request, $id);
        $result = $this->trail->undo($action, $request->user());

        return redirect()->route('actions.show', $action->id)
            ->with($result['ok'] ? 'status' : 'error', $result['message']);
    }

    /*
     * DELETE /undo-ledger/actions/{id}/delete — remove the action and its
     * audit events.
     */
    public function destroy(Request $request, int $id): RedirectResponse
    {
        $action = $this->findAction($request, $id);
        $intent = $action->intent;

        $this->trail->delete($action, $request->user());

        return redirect()->route('actions.index')
            ->with('status', 'Action deleted: '.$intent);
    }

    private function findAction(Request $request, int $id): Action
    {
        $teamIds = array_map(fn (Team $team) => $team->id, $request->user()->teams());

        $action = Action::query()->where('id', $id)->first();

        if ($action === null || ! in_array($action->team_id, $teamIds, true)) {
            abort(404, 'That action is not in your workspace.');
        }

        return $action;
    }
}
