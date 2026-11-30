<?php

namespace App\Http\Controllers;

use App\Models\Save;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SavedItemController extends Controller
{
    /**
     * The signed-in user's saved items.
     */
    public function index(): View
    {
        return view('saved/index', [
            'saves' => request()->user()->saves()->with('item')->orderByDesc('created_at')->get(),
        ]);
    }

    /**
     * Remove a save row. Only the owner's own saves can be removed.
     */
    public function remove(Save $save): RedirectResponse
    {
        $save->delete();

        return redirect()->route('saved')
            ->with('status', 'Removed from your saved list.');
    }
}
