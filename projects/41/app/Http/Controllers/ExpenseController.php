<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\KeywordRule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    /**
     * Expenses page: list, add, edit, soft-delete.
     */
    public function index(Request $request): View
    {
        $expenses = $request->user()->expenses()
            ->with('user')
            ->latest()
            ->get();

        // Inactive (soft-deleted) expenses stay visible, marked as such.
        $all = Expense::where('user_id', $request->user()->id)
            ->orderBy('created_at', 'desc')
            ->get();

        return view('expenses', [
            'expenses' => $all,
            'activeCount' => $expenses->count(),
            'totalMonthly' => $expenses->sum('monthly_cost'),
            'rules' => KeywordRule::all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateExpense($request);

        $expense = new Expense([
            'user_id' => $request->user()->id,
            'active' => true,
            'expense_name' => $validated['expense_name'],
            'monthly_cost' => $validated['monthly_cost'],
            'keyword' => $validated['keyword'] ?? null,
        ]);

        $expense->applyKeywordRule();
        $expense->save();

        return redirect()->route('expenses')
            ->with('status', 'Expense added: '.$expense->expense_name.'. Estimated equity after 12 months: $'.$expense->estimated_equity().'.');
    }

    public function update(Request $request, Expense $expense): RedirectResponse
    {
        $this->authorizeExpense($request, $expense);

        $validated = $this->validateExpense($request);

        $expense->fill($validated);
        $expense->applyKeywordRule();
        $expense->save();

        return redirect()->route('expenses')
            ->with('status', 'Expense updated: '.$expense->expense_name.'.');
    }

    /**
     * Soft delete: the row stays (the PRD says delete soft-deletes), the
     * dashboard and score stop counting it.
     */
    public function destroy(Request $request, Expense $expense): RedirectResponse
    {
        $this->authorizeExpense($request, $expense);

        $expense->active = false;
        $expense->save();

        return redirect()->route('expenses')
            ->with('status', 'Expense removed from your tracker: '.$expense->expense_name.'.');
    }

    protected function validateExpense(Request $request): array
    {
        return $request->validate([
            'expense_name' => ['required', 'string', 'max:255'],
            'monthly_cost' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'keyword' => ['nullable', 'string', 'max:255'],
        ]);
    }

    protected function authorizeExpense(Request $request, Expense $expense): void
    {
        if ($expense->user_id !== $request->user()->id) {
            abort(404);
        }
    }
}
