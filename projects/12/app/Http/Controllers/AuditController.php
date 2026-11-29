<?php

namespace App\Http\Controllers;

use App\Models\AuditEvent;
use App\Models\FraudFlag;
use App\Models\Receipt;
use App\Models\SpendRequest;
use App\Support\Csv;
use App\Models\Team;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The audit export: requests, receipts, fraud flags, and audit events in one
 * CSV. Export is a paid feature per the PRD.
 */
class AuditController extends Controller
{
    public function export(Request $request): Response
    {
        $team = Team::forUser($request->user());

        if (! $team->isPaid()) {
            abort(403, 'Audit export is a paid feature. Upgrade in Billing to export the audit trail.');
        }

        AuditEvent::create([
            'team_id' => $team->id,
            'actor' => $request->user()->display_name,
            'action' => 'audit_export: full audit trail downloaded',
        ]);

        $requests = $team->requests()->orderBy('id')->get();
        $receipts = Receipt::whereIn('request_id', $requests->pluck('id')->all())->orderBy('id')->get();
        $flags = FraudFlag::whereIn('request_id', $requests->pluck('id')->all())->orderBy('id')->get();
        $events = $team->auditEvents()->orderBy('id')->get();

        $lines = [];
        $lines[] = 'team: '.$team->name.' (plan '.$team->plan.', billing '.$team->billing_status.')';

        $lines[] = '';
        $lines[] = 'requests';
        $lines[] = Csv::row(['id', 'created_at', 'card_id', 'merchant', 'merchant_category', 'amount', 'decision', 'score', 'approved_amount', 'status']);
        foreach ($requests as $r) {
            $lines[] = Csv::row([
                $r->id, $r->created_at, $r->card_id, $r->merchant, $r->merchant_category,
                $r->amount, $r->decision, $r->score, $r->approved_amount, $r->status,
            ]);
        }

        $lines[] = '';
        $lines[] = 'receipts';
        $lines[] = Csv::row(['id', 'receipt_number', 'request_id', 'merchant', 'amount', 'purpose', 'decision', 'issued_at']);
        foreach ($receipts as $receipt) {
            $lines[] = Csv::row([
                $receipt->id, $receipt->receipt_number, $receipt->request_id, $receipt->merchant,
                $receipt->amount, $receipt->purpose, $receipt->decision, $receipt->issued_at,
            ]);
        }

        $lines[] = '';
        $lines[] = 'fraud_flags';
        $lines[] = Csv::row(['id', 'request_id', 'reason', 'severity', 'reviewed', 'note', 'created_at']);
        foreach ($flags as $flag) {
            $lines[] = Csv::row([
                $flag->id, $flag->request_id, $flag->reason, $flag->severity,
                $flag->reviewed ? 'yes' : 'no', $flag->note ?? '', $flag->created_at,
            ]);
        }

        $lines[] = '';
        $lines[] = 'audit_events';
        $lines[] = Csv::row(['id', 'created_at', 'actor', 'action', 'request_id']);
        foreach ($events as $event) {
            $lines[] = Csv::row([
                $event->id, $event->created_at, $event->actor, $event->action, $event->request_id ?? '',
            ]);
        }

        return response(implode("\n", $lines)."\n", 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="spendgate-audit.csv"',
        ]);
    }
}
