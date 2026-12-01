<?php

namespace App\Http\Controllers;

use App\Models\AdAccount;
use App\Models\AdCreative;
use App\Models\BriefPack;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Ad account import (PRD page "Ad account import").
 *
 * CSV upload or pasted rows are parsed, validated, saved to app_31_ad_creatives,
 * and shown in a table. "Save" persists, "Clear" removes the draft rows.
 * The app never connects to Meta: every row here is typed or uploaded by the
 * operator (PRD: no ad-account access, no live scoring).
 */
class AdAccountController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        return view('import', [
            'user' => $user,
            'accounts' => $user->adAccounts()->orderBy('created_at', 'desc')->get(),
            'creatives' => AdCreative::where('user_id', $user->id)->orderBy('id')->get(),
            'seeded' => AdCreative::whereNull('user_id')->orderBy('winner_id')->get(),
            'limits' => $user->limits(),
        ]);
    }

    public function import(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'account_name' => ['required', 'string', 'max:255'],
            'source' => ['required', 'in:csv_upload,csv_paste'],
            'csv' => ['nullable', 'string'],
            'csv_file' => ['nullable', 'file', 'mimes:csv,txt', 'max:2000'],
        ]);

        $user = Auth::user();
        $limits = $user->limits();

        if ($user->adAccounts()->count() >= $limits->max_ad_accounts) {
            return redirect()->route('import')
                ->with('error', 'Your plan allows '.$limits->max_ad_accounts.' ad account(s). Upgrade on the Billing page to import more.');
        }

        $raw = $validated['source'] === 'csv_upload'
            ? file_get_contents($request->file('csv_file')->getRealPath())
            : (string) ($validated['csv'] ?? '');

        $rows = $this->parseCsv($raw);

        if ($rows === null) {
            return redirect()->route('import')
                ->with('error', 'No usable rows. Include a header row: hook,body,cta,format,active_days.');
        }

        $invalid = [];
        foreach ($rows as $index => $row) {
            if (trim($row['hook'] ?? '') === '' || trim($row['body'] ?? '') === '') {
                $invalid[] = 'Row '.($index + 1).': hook and body are required.';
            }
        }

        if ($invalid !== []) {
            return redirect()->route('import')->with('error', implode(' ', $invalid));
        }

        $existing = AdCreative::where('user_id', $user->id)->count();
        $allowed = max(0, $limits->max_variations - $existing);

        if ($allowed === 0) {
            return redirect()->route('import')
                ->with('error', 'Import limit reached: your plan generates '.$limits->max_variations.' variations, so '.$limits->max_variations.' creatives is the cap.');
        }

        $account = AdAccount::create([
            'user_id' => $user->id,
            'account_name' => $validated['account_name'],
            'source' => $validated['source'],
            'imported_at' => now(),
            'status' => 'draft',
        ]);

        foreach (array_slice($rows, 0, $allowed) as $index => $row) {
            AdCreative::create([
                'ad_account_id' => $account->id,
                'user_id' => $user->id,
                'winner_id' => trim($row['winner_id'] ?? '') !== ''
                    ? trim($row['winner_id'])
                    : 'I'.$account->id.'-'.($index + 1),
                'product_angle' => $row['product_angle'] ?? null,
                'hook' => trim($row['hook']),
                'body' => trim($row['body']),
                'cta' => trim($row['cta'] ?? '') !== '' ? trim($row['cta']) : 'Start today',
                'format' => trim($row['format'] ?? '') !== '' ? trim($row['format']) : 'Static image',
                'active_days' => isset($row['active_days']) && $row['active_days'] !== '' ? (int) $row['active_days'] : null,
                'source_rule' => 'Operator import — no live ad-account access',
            ]);
        }

        $skipped = max(0, count($rows) - $allowed);

        return redirect()->route('import')
            ->with('status', 'Saved '.min(count($rows), $allowed).' creative(s) from "'.($validated['account_name']).'".'
                .($skipped > 0 ? ' '.$skipped.' row(s) skipped: plan limit reached.' : ''));
    }

    public function clear(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $accountIds = $user->adAccounts()->pluck('id');
        $creativeIds = AdCreative::where('user_id', $user->id)->pluck('id');

        // Packs keep their saved briefs; only the winner pointer is released.
        if ($creativeIds->count() > 0) {
            BriefPack::whereIn('winner_id', $creativeIds)->update(['winner_id' => null]);
            AdCreative::whereIn('id', $creativeIds)->delete();
        }

        if ($accountIds->count() > 0) {
            AdAccount::whereIn('id', $accountIds)->delete();
        }

        return redirect()->route('import')
            ->with('status', 'Draft import rows cleared. Seeded competitor winners were left untouched.');
    }

    /**
     * Parse CSV text into associative rows, or null when there is no header.
     */
    private function parseCsv(string $raw): ?array
    {
        $lines = array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $raw)), fn ($line) => $line !== '');

        if ($lines === []) {
            return null;
        }

        $header = str_getcsv(array_shift($lines));
        $header = array_map(fn ($column) => strtolower(trim($column)), $header);

        if (! in_array('hook', $header, true) || ! in_array('body', $header, true)) {
            return null;
        }

        $rows = [];

        foreach ($lines as $line) {
            $values = str_getcsv($line);
            $row = [];

            foreach ($header as $position => $column) {
                $row[$column] = $values[$position] ?? '';
            }

            $rows[] = $row;
        }

        return $rows;
    }
}
