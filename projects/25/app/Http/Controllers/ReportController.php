<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Org;
use App\Models\Report;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Staff report (PRD page "Staff report"): filter clients by completion status,
 * export CSV, and generate the pilot report the named buyer asked for.
 *
 * CSV export and the pilot report template are Org License features: the paid
 * check runs server-side here, before anything is generated, not in the view.
 */
class ReportController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if (! $user->isStaff()) {
            return redirect()->route('dashboard')->with('error', 'Only org staff can open the staff report.');
        }

        $org = $user->org;
        $filter = $request->query('status', 'all');

        return view('report.index', [
            'org' => $org,
            'filter' => $filter,
            'rows' => $this->rows($org, $filter),
            'reports' => Report::where('org_id', $org->id)->orderBy('generated_at', 'desc')->get(),
        ]);
    }

    /**
     * Export CSV, generated from shared database records, never browser state.
     */
    public function export(Request $request): Response|RedirectResponse
    {
        $user = $request->user();

        if (! $user->isStaff()) {
            return redirect()->route('dashboard')->with('error', 'Only org staff can export the client report.');
        }

        $org = $user->org;

        if (! $org->isPaid()) {
            return redirect()->route('billing')->with(
                'error',
                'CSV export is an Org License feature. This org is on the Pilot Org plan ($0, up to 20 clients). Buy the Org License ($1,000 one-time) to unlock export and the pilot report template.'
            );
        }

        return response($this->csv($this->rows($org, $request->query('status', 'all'))), 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="hearthline-'.Str::slug($org->name).'-clients.csv"',
        ]);
    }

    /**
     * Generate the pilot report: a stored report row plus the CSV file it was
     * written from, both from the shared database.
     */
    public function generate(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->isStaff()) {
            return redirect()->route('dashboard')->with('error', 'Only org staff can generate the pilot report.');
        }

        $org = $user->org;

        if (! $org->isPaid()) {
            return redirect()->route('billing')->with(
                'error',
                'The pilot report template is an Org License feature. Buy the Org License ($1,000 one-time) to generate it.'
            );
        }

        $rows = $this->rows($org, $request->query('status', 'all'));
        $name = $request->input('report_name', 'Pilot report — '.now()->format('Y-m-d'));
        $path = 'reports/'.Str::slug($name).'-'.now()->format('Y-m-d-H-i').'.csv';

        Storage::disk('local')->put($path, $this->csv($rows));

        $report = Report::create([
            'org_id' => $org->id,
            'report_name' => $name,
            'generated_at' => now(),
            'csv_path' => $path,
        ]);

        return redirect()->route('report.index')
            ->with('status', 'Pilot report generated: '.$report->report_name.' ('.count($rows).' clients).');
    }

    public function download(Request $request, Report $report): Response|RedirectResponse
    {
        $user = $request->user();

        if (! $user->isStaff() || $report->org_id !== $user->org_id) {
            return redirect()->route('dashboard')->with('error', 'You can only open reports from your own organization.');
        }

        if (! Storage::disk('local')->exists($report->csv_path)) {
            return redirect()->route('report.index')
                ->with('error', 'The file for “'.$report->report_name.'” is no longer available. Generate the report again.');
        }

        return response(Storage::disk('local')->get($report->csv_path), 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="'.basename($report->csv_path).'"',
        ]);
    }

    /**
     * One row per client, read from the shared database.
     */
    protected function rows(Org $org, string $filter): array
    {
        $clients = Client::where('org_id', $org->id)->orderBy('display_name')->get();

        if ($filter === 'completed') {
            $clients = $clients->filter(fn (Client $client) => $client->hasCompleted());
        } elseif ($filter === 'incomplete') {
            $clients = $clients->filter(fn (Client $client) => ! $client->hasCompleted());
        }

        return $clients->map(fn (Client $client) => [
            'client' => $client->display_name,
            'account_status' => $client->status,
            'anchor' => $client->activeAnchor()?->anchor_text ?? '',
            'keyword' => $client->activeAnchor()?->anchor_keyword ?? '',
            'next_action' => $client->activeAnchor()?->nextAction()->action_text ?? '',
            'completed' => $client->hasCompleted() ? 'yes' : 'no',
            'last_completed_at' => $client->activeAnchor()?->completionEvents()->first()?->completed_at?->format('Y-m-d H:i') ?? '',
        ])->values()->all();
    }

    protected function csv(array $rows): string
    {
        $lines = [implode(',', array_keys($rows[0] ?? [
            'client' => '',
            'account_status' => '',
            'anchor' => '',
            'keyword' => '',
            'next_action' => '',
            'completed' => '',
            'last_completed_at' => '',
        ]))];

        foreach ($rows as $row) {
            $lines[] = implode(',', array_map(
                fn ($value) => '"'.str_replace('"', '""', (string) $value).'"',
                $row,
            ));
        }

        return implode("\n", $lines)."\n";
    }
}
