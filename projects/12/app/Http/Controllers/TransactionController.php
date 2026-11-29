<?php

namespace App\Http\Controllers;

use App\Models\Receipt;
use App\Models\SpendRequest;
use App\Models\Team;
use App\Support\Csv;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class TransactionController extends Controller
{
    /**
     * Searchable transaction history: filter by status, date, merchant,
     * category.
     */
    public function index(Request $request): View
    {
        $team = Team::forUser($request->user());
        $query = $this->filtered($team, $request);

        return view('transactions/index', [
            'team' => $team,
            'requests' => $query->latest()->take(100)->get(),
            'filters' => [
                'status' => $request->query('status', ''),
                'merchant' => $request->query('merchant', ''),
                'date' => $request->query('date', ''),
                'category' => $request->query('category', ''),
            ],
        ]);
    }

    /**
     * A receipt record: amount, merchant, purpose, decision, issued date.
     */
    public function show(Request $request, int $id): View
    {
        $team = Team::forUser($request->user());

        $spendRequest = SpendRequest::where('team_id', $team->id)->findOrFail($id);

        return view('transactions/show', [
            'team' => $team,
            'spendRequest' => $spendRequest,
            'receipt' => $spendRequest->receipt,
            'flags' => $spendRequest->flags,
        ]);
    }

    /**
     * CSV export of the filtered requests and their receipts.
     */
    public function export(Request $request): Response
    {
        $team = Team::forUser($request->user());
        $requests = $this->filtered($team, $request)->latest()->get();

        $receipts = Receipt::whereIn('request_id', $requests->pluck('id')->all())->get();

        return Csv::download(
            'spendgate-transactions.csv',
            ['request_id', 'issued_at', 'card_id', 'merchant', 'merchant_category', 'amount', 'decision', 'score', 'approved_amount', 'status', 'receipt_number'],
            $requests->map(fn (SpendRequest $r) => [
                $r->id,
                $r->created_at,
                $r->card_id,
                $r->merchant,
                $r->merchant_category,
                $r->amount,
                $r->decision,
                $r->score,
                $r->approved_amount,
                $r->status,
                $receipts->firstWhere('request_id', $r->id)?->receipt_number ?? '',
            ])->all(),
        );
    }

    private function filtered(Team $team, Request $request)
    {
        $query = $team->requests();

        if ($request->query('status')) {
            $query = $query->where('status', $request->query('status'));
        }

        if ($request->query('merchant')) {
            $query = $query->where('merchant', 'like', '%'.$request->query('merchant').'%');
        }

        if ($request->query('category')) {
            $query = $query->where('merchant_category', $request->query('category'));
        }

        if ($request->query('date')) {
            $query = $query->whereDate('created_at', $request->query('date'));
        }

        return $query;
    }
}
