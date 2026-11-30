<?php

namespace App\Http\Controllers;

use App\Models\Action;
use App\Models\GoalKeyword;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LandingController extends Controller
{
    /**
     * Public landing page. A visitor sees the app name, one current action,
     * the neighborhood and goal selectors, and the two calls to action.
     * Nothing is saved for a visitor — all durable state is server-side and
     * belongs to a signed-in user.
     */
    public function index(Request $request): View
    {
        $neighborhood = $request->query('neighborhood');
        $goal = $request->query('goal');

        $sample = Action::query()
            ->where('is_pack', false)
            ->when($neighborhood, fn ($query) => $query->where('neighborhood', $neighborhood))
            ->when($goal, fn ($query) => $query->where('goal_keyword', $goal))
            ->orderBy('id')
            ->first();

        return view('welcome', [
            'sample' => $sample,
            'neighborhoods' => Action::where('is_pack', false)->distinct()->pluck('neighborhood'),
            'goals' => GoalKeyword::orderBy('keyword')->pluck('keyword'),
            'neighborhood' => $neighborhood,
            'goal' => $goal,
        ]);
    }
}
