<?php

namespace App\Http\Controllers;

use App\Models\AuditEvent;
use App\Models\FraudFlag;
use App\Models\SpendRequest;
use App\Support\Csv;
use Illuminate\Http\RedirectResponse;
use App\Models\Team;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class FraudFlagController extends Controller
{
    public function index(Request $request): View
    {
        $team = Team::forUser($request->user());
        $flags = $this->flagsFor($team, $request->query('severity'));

        return view('flags/index', [
            'team' => $team,
            'flags' => $flags,
            'severity' => $request->query('severity', ''),
        ]);
    }

    public function review(Request $request, FraudFlag $flag): RedirectResponse
    {
        $team = Team::forUser($request->user());

        if (! $this->owns($team, $flag)) {
            abort(403, 'That flag belongs to another team.');
        }

        $flag->update(['reviewed' => true]);

        AuditEvent::create([
            'team_id' => $team->id,
            'actor' => $request->user()->display_name,
            'action' => 'fraud_flag_reviewed: flag '.$flag->id,
            'request_id' => $flag->request_id,
        ]);

        return redirect()->route('flags')->with('status', 'Flag '.$flag->id.' marked reviewed.');
    }

    public function note(Request $request, FraudFlag $flag): RedirectResponse
    {
        $team = Team::forUser($request->user());

        if (! $this->owns($team, $flag)) {
            abort(403, 'That flag belongs to another team.');
        }

        $validated = $request->validate(['note' => ['required', 'string', 'max:1000']]);

        $flag->update(['note' => $validated['note']]);

        AuditEvent::create([
            'team_id' => $team->id,
            'actor' => $request->user()->display_name,
            'action' => 'fraud_flag_note: flag '.$flag->id.' — '.$validated['note'],
            'request_id' => $flag->request_id,
        ]);

        return redirect()->route('flags')->with('status', 'Note added to flag '.$flag->id.'.');
    }

    public function export(Request $request): Response
    {
        $team = Team::forUser($request->user());
        $flags = $this->flagsFor($team, $request->query('severity'));

        $audit = $team->auditEvents()->latest()->get();

        return Csv::download(
            'spendgate-flags.csv',
            ['flag_id', 'created_at', 'request_id', 'merchant', 'reason', 'severity', 'reviewed', 'note'],
            $flags->map(fn (FraudFlag $flag) => [
                $flag->id,
                $flag->created_at,
                $flag->request_id,
                SpendRequest::find($flag->request_id)?->merchant ?? '',
                $flag->reason,
                $flag->severity,
                $flag->reviewed ? 'yes' : 'no',
                $flag->note ?? '',
            ])->all(),
        );
    }

    private function flagsFor($team, ?string $severity)
    {
        $requestIds = $team->requests()->pluck('id')->all();

        $query = $requestIds === []
            ? FraudFlag::where('id', -1)
            : FraudFlag::whereIn('request_id', $requestIds);

        if ($severity) {
            $query = $query->where('severity', $severity);
        }

        return $query->latest()->get();
    }

    private function owns($team, FraudFlag $flag): bool
    {
        return SpendRequest::where('team_id', $team->id)->where('id', $flag->request_id)->exists();
    }
}
