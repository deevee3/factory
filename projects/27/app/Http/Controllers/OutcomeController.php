<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Outcome inbox — what came back from the call: the outcome, the transcript,
 * the receipts, and the next-step checklist the agent left.
 */
class OutcomeController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('outcomes', [
            'completed' => Task::where('user_id', $user->id)
                ->where('status', 'completed')
                ->orderBy('updated_at', 'desc')
                ->get(),
            'failed' => Task::where('user_id', $user->id)
                ->where('status', 'failed')
                ->orderBy('updated_at', 'desc')
                ->get(),
        ]);
    }
}
