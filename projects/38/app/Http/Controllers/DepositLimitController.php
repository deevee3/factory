<?php

namespace App\Http\Controllers;

use App\Models\DepositLimit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DepositLimitController extends Controller
{
    /**
     * The deposit-limit due list: limits the user still has to set, which are
     * overdue, and which are already set.
     */
    public function index(Request $request): View
    {
        $limits = DepositLimit::where('user_id', $request->user()->id)
            ->orderBy('due_date')
            ->get();

        return view('deposit-limits', [
            'limits' => $limits,
            'overdueCount' => $limits->filter(fn (DepositLimit $limit) => $limit->isOverdue())->count(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'limit_amount' => ['required', 'numeric', 'min:1', 'max:100000'],
            'due_date' => ['required', 'date'],
        ]);

        DepositLimit::create([
            'user_id' => $request->user()->id,
            'limit_amount' => $validated['limit_amount'],
            'due_date' => $validated['due_date'],
            'status' => 'due',
        ]);

        return redirect()->route('deposit-limits')
            ->with('status', 'Deposit limit added to the due list: $'.number_format($validated['limit_amount'], 2).' by '.$validated['due_date'].'.');
    }

    /**
     * Mark a limit as set. That is the whole point of the list: the date has a
     * real action attached to it.
     */
    public function markSet(Request $request, int $id): RedirectResponse
    {
        $limit = DepositLimit::where('user_id', $request->user()->id)->findOrFail($id);

        $limit->update(['status' => 'set']);

        return redirect()->route('deposit-limits')
            ->with('status', 'Deposit limit of $'.number_format($limit->limit_amount, 2).' marked set.');
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $limit = DepositLimit::where('user_id', $request->user()->id)->findOrFail($id);

        $limit->delete();

        return redirect()->route('deposit-limits')
            ->with('status', 'Deposit limit removed from the list.');
    }
}
