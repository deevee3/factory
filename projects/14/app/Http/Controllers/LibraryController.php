<?php

namespace App\Http\Controllers;

use App\Models\Recommendation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LibraryController extends Controller
{
    /**
     * The curator's recommendation table — the rows the matcher reads.
     */
    public function index(): View
    {
        $this->curator();

        return view('library/index', [
            'recommendations' => Recommendation::orderBy('id')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->curator();

        Recommendation::create($this->validated($request));

        return redirect()->route('library.index')
            ->with('status', 'Recommendation added.');
    }

    public function update(Request $request, Recommendation $recommendation): RedirectResponse
    {
        $this->curator();

        $recommendation->update($this->validated($request));

        return redirect()->route('library.index')
            ->with('status', 'Recommendation updated. Matching uses the new row immediately.');
    }

    public function destroy(Recommendation $recommendation): RedirectResponse
    {
        $this->curator();

        $recommendation->delete();

        return redirect()->route('library.index')
            ->with('status', 'Recommendation removed.');
    }


    private function validated(Request $request): array
    {
        return $request->validate([
            'city' => ['required', 'string', 'max:120'],
            'occasion' => ['required', 'string', 'max:120'],
            'budget_band' => ['required', 'string', 'max:60'],
            'vibe' => ['required', 'string', 'max:60'],
            'dietary_need' => ['required', 'string', 'max:60'],
            'pick_name' => ['required', 'string', 'max:200'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);
    }
}
