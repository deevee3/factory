<?php

namespace App\Http\Controllers;

use App\Models\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditHistoryController extends Controller
{
    /**
     * Audit history: every saved audit for the signed-in user.
     */
    public function index(Request $request): View
    {
        return view('audits', [
            'audits' => $request->user()->audits,
        ]);
    }

    /**
     * Delete an audit. Its tasks, exit plans, and artifacts cascade away with
     * it (foreign keys cascade on delete).
     */
    public function destroy(Request $request, Audit $audit): RedirectResponse
    {
        if ($audit->user_id !== $request->user()->id) {
            abort(404, 'That audit is not yours.');
        }

        $audit->delete();

        return redirect()->route('audits')
            ->with('status', 'Audit deleted.');
    }
}
