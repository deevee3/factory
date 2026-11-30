<?php

namespace App\Http\Controllers;

use App\Models\Audit;
use App\Models\AuditEvent;
use App\Models\Export;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ReportController extends Controller
{
    /**
     * Audit report: which detail was used, why, and whether it was removed.
     */
    public function report(Request $request, Audit $audit): View
    {
        $this->ownedAudit($request, $audit);

        return view('audits.report', [
            'audit' => $audit,
            'details' => $audit->details,
            'responses' => $audit->responses,
            'forgets' => $audit->forgets,
            'exports' => $audit->exports,
            'canExport' => $request->user()->isPaid(),
            'plan' => $request->user()->plan(),
        ]);
    }

    /**
     * Download the audit as CSV. Paid plans only; every download is recorded.
     */
    public function csv(Request $request, Audit $audit): Response|RedirectResponse
    {
        $this->ownedAudit($request, $audit);

        if (! $request->user()->isPaid()) {
            return redirect()->route('audits.report', $audit)
                ->with('error', 'CSV export needs the Audit Pilot or Team Audit plan. Upgrade to download the audit report.');
        }

        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, ['audit', 'task', 'action', 'keyword', 'detail', 'detail_state', 'reply', 'occurred_at']);

        foreach ($audit->responses as $response) {
            $detail = $response->detail;
            fputcsv($handle, [
                $audit->name,
                $response->task?->task_text,
                $response->action,
                $detail?->rule?->keyword,
                $detail?->detail,
                $detail ? ($detail->active ? 'active' : 'removed') : 'none',
                $response->reply,
                $response->created_at->toIso8601String(),
            ]);
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        Export::create([
            'audit_id' => $audit->id,
            'user_id' => $request->user()->id,
            'format' => 'csv',
        ]);

        AuditEvent::create([
            'audit_id' => $audit->id,
            'event_type' => 'report_exported',
            'payload' => ['text' => 'Audit report downloaded as CSV by '. $request->user()->email .'.'],
        ]);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="warmsignal-audit-'.$audit->id.'.csv"',
        ]);
    }

    /**
     * Audit history: every Ask/Why/Forget event and every housekeeping event,
     * newest first.
     */
    public function history(Request $request, Audit $audit): View
    {
        $this->ownedAudit($request, $audit);

        return view('audits.history', [
            'audit' => $audit,
            'trail' => $audit->trail(),
        ]);
    }

    /**
     * Detail ledger: every personal detail this audit holds, active or removed,
     * with the rule that introduced it.
     */
    public function ledger(Request $request, Audit $audit): View
    {
        $this->ownedAudit($request, $audit);

        return view('audits.details', [
            'audit' => $audit,
            'details' => $audit->details,
        ]);
    }

    protected function ownedAudit(Request $request, Audit $audit): void
    {
        if ($audit->user_id !== $request->user()->id) {
            abort(404);
        }
    }
}
