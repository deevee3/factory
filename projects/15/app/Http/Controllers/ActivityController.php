<?php

namespace App\Http\Controllers;

use App\Models\Action;
use App\Models\Export;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ActivityController extends Controller
{
    /**
     * Everything the assistant did: accepted, edited, ignored, snoozed,
     * imported, and reminder actions. Filters: date, type, status.
     */
    public function index(Request $request): View
    {
        $user = Auth::user();

        $query = Action::where('user_id', $user->id);

        if ($request->query('type')) {
            $query->where('action_type', $request->query('type'));
        }

        if ($request->query('status')) {
            $query->where('status', $request->query('status'));
        }

        if ($request->query('date')) {
            $query->whereDate('created_at', $request->query('date'));
        }

        return view('activity/index', [
            'user' => $user,
            'actions' => $query->orderBy('created_at', 'desc')->get(),
            'types' => Action::where('user_id', $user->id)->distinct()->pluck('action_type'),
        ]);
    }

    /**
     * Export CSV of the action history. Pro plan only; the export is audited.
     */
    public function export(Request $request): Response|RedirectResponse
    {
        $user = Auth::user();

        if (! $user->isPro()) {
            return redirect()->route('activity.index')
                ->with('error', 'Export is a Pro feature. Upgrade to Pro to export your activity history.');
        }

        $actions = Action::where('user_id', $user->id)->orderBy('created_at', 'desc')->get();

        Export::create([
            'user_id' => $user->id,
            'file_name' => 'afterthought-activity.csv',
            'file_type' => 'csv',
            'rows_exported' => count($actions),
        ]);

        $csv = "created_at,type,status,suggestion,payload\n";

        foreach ($actions as $action) {
            $csv .= implode(',', [
                $action->created_at->toIso8601String(),
                $action->action_type,
                $action->status,
                $action->payload['suggestion'] ?? $action->payload['task'] ?? $action->payload['rule'] ?? $action->payload['file'] ?? $action->payload['reminder'] ?? '',
                json_encode($action->payload),
            ])."\n";
        }

        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="afterthought-activity.csv"',
        ]);
    }
}
