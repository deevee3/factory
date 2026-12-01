<?php

namespace App\Http\Controllers;

use App\Models\FeelingLog;
use App\Models\Item;
use App\Models\Swap;
use App\Models\UserItem;
use Illuminate\Support\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HistoryController extends Controller
{
    /**
     * History: saved items, swaps, and feeling logs, filterable by item,
     * flag, or date range. Everything comes from the shared database.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $item = trim((string) $request->query('item', ''));
        $flag = trim((string) $request->query('flag', ''));
        $since = $request->query('since');
        $until = $request->query('until');

        $sinceDate = $since ? Carbon::parse($since) : null;
        $untilDate = $until ? Carbon::parse($until)->endOfDay() : null;

        $saved = UserItem::where('user_id', $user->id)
            ->orderBy('saved_at', 'desc')
            ->get()
            ->filter(fn (UserItem $row) => $this->matches($row->item, $item, $flag, $row->saved_at, $sinceDate, $untilDate));

        $swaps = Swap::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->get()
            ->filter(fn (Swap $swap) => $this->matches($swap->item, $item, $flag, $swap->created_at, $sinceDate, $untilDate));

        $logs = FeelingLog::where('user_id', $user->id)
            ->orderBy('logged_at', 'desc')
            ->get()
            ->filter(fn (FeelingLog $log) => $this->matches($log->swap?->item, $item, $flag, $log->logged_at, $sinceDate, $untilDate));

        return view('history', [
            'saved' => $saved,
            'swaps' => $swaps,
            'logs' => $logs,
            'filters' => ['item' => $item, 'flag' => $flag, 'since' => $since, 'until' => $until],
        ]);
    }

    /**
     * One filter path for all three history sections: item name, flag, and the
     * date the record was created or logged.
     */
    private function matches(?Item $item, string $nameFilter, string $flagFilter, $when, ?Carbon $since, ?Carbon $until): bool
    {
        if ($nameFilter !== '' && stripos($item?->name ?? '', $nameFilter) === false) {
            return false;
        }

        if ($flagFilter !== '' && ! in_array($flagFilter, $item?->flags() ?? [], true)) {
            return false;
        }

        if ($since && $when < $since) {
            return false;
        }

        if ($until && $when > $until) {
            return false;
        }

        return true;
    }

    public function deleteSavedItem(Request $request, UserItem $savedItem): RedirectResponse
    {
        if ($savedItem->user_id !== $request->user()->id) {
            return redirect()->route('history.index')->with('error', 'That saved item belongs to another account.');
        }

        $savedItem->delete();

        return redirect()->route('history.index')->with('status', 'Removed that saved item.');
    }

    public function deleteLog(Request $request, FeelingLog $log): RedirectResponse
    {
        if ($log->user_id !== $request->user()->id) {
            return redirect()->route('history.index')->with('error', 'That log belongs to another account.');
        }

        $log->delete();

        return redirect()->route('history.index')->with('status', 'Removed that feeling log.');
    }
}
