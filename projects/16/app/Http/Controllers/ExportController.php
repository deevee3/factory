<?php

namespace App\Http\Controllers;

use App\Models\ExportRecord;
use App\Models\Trip;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ExportController extends Controller
{
    /**
     * Export page: explains what the season CSV contains, and blocks free
     * accounts with an upgrade prompt (CSV export is a paid feature).
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $profile = $user->profile;

        return view('export', [
            'profile' => $profile,
            'isPaid' => $user->isPaid(),
            'tripCount' => Trip::forUser($user)
                ->where('trip_date', '>=', $profile->seasonStart()->toDateString())
                ->where('trip_date', '<=', $profile->seasonEnd()->toDateString())
                ->count(),
            'exports' => ExportRecord::where('user_id', $user->id)->latest('created_at')->take(10)->get(),
            'filters' => ['month' => $request->query('month', '')],
        ]);
    }

    /**
     * Build the season CSV from the stored rows and start the download. Every
     * download is recorded in lobster_exports.
     */
    public function csv(Request $request): Response|RedirectResponse
    {
        $user = $request->user();
        $profile = $user->profile;

        if (! $user->isPaid()) {
            return redirect()->route('export.index')->with(
                'error',
                'CSV export is a paid feature. Subscribe for $5/mo or $49 for the season to download your season.'
            );
        }

        $season = $request->query('season', $profile->seasonLabel());

        $trips = Trip::forUser($user)
            ->where('trip_date', '>=', $profile->seasonStart()->toDateString())
            ->where('trip_date', '<=', $profile->seasonEnd()->toDateString())
            ->get();

        $rows = [];

        foreach ($trips as $trip) {
            foreach ($trip->recommendations()->orderBy('id')->get() as $recommendation) {
                $rows[] = [
                    'trip_date' => $trip->trip_date->format('Y-m-d'),
                    'location' => $trip->location,
                    'weather' => $trip->weatherLabel(),
                    'catch_count' => $trip->catch_count,
                    'gear_issue' => $trip->gearIssueLabel(),
                    'market_price_per_lb' => $trip->market_price,
                    'outcome' => $trip->outcome,
                    'recommendation' => $recommendation->recommendation_text,
                    'risk_warning' => $recommendation->risk_warning,
                    'estimated_savings' => $recommendation->estimated_savings,
                    'gear_issue_fixed' => $trip->gearIssues()->whereNotNull('fixed_at')->count() > 0 ? 'yes' : 'no',
                ];
            }
        }

        $totalSavings = 0;

        foreach ($trips as $trip) {
            $totalSavings += (int) $trip->recommendations()->sum('estimated_savings');
        }

        $month = $request->query('month', '');
        $fileName = 'dock-decision-' . ($month !== '' ? $month : ($profile ? $profile->seasonStart()->format('Y-m') : now()->format('Y-m'))) . '.csv';

        $csv = "trip_date,location,weather,catch_count,gear_issue,market_price_per_lb,outcome,recommendation,risk_warning,estimated_savings,gear_issue_fixed\n";

        foreach ($rows as $row) {
            $csv .= implode(',', array_map(function ($value): string {
                $value = (string) ($value ?? '');

                return '"'.str_replace('"', '""', $value).'"';
            }, $row));
            $csv .= "\n";
        }

        $csv .= "\nSeason total estimated savings,\"".$totalSavings."\"\n";

        $record = ExportRecord::create([
            'user_id' => $user->id,
            'season' => $season,
            'file_name' => $fileName,
            'created_at' => now(),
        ]);

        $record->increment('download_count');

        return new Response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$fileName.'"',
        ]);
    }
}
