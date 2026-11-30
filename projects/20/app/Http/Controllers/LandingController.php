<?php

namespace App\Http\Controllers;

use App\Models\LearningSprint;
use Illuminate\Database\QueryException;
use Illuminate\View\View;

class LandingController extends Controller
{
    /**
     * Landing page: the sprint model, a sample sprint preview, the plans,
     * and the sign-in invite. Public — no account needed to read it.
     */
    public function index(): View
    {
        $sample = null;
        $dbError = null;

        try {
            $sample = LearningSprint::where('fallback', true)
                ->where('goal_category', 'Data Analytics')
                ->first();
        } catch (QueryException $e) {
            $dbError = 'The shared database is not reachable right now. Run '
                .'php artisan factory:db-status to check the connection.';
        }

        return view('welcome', [
            'sample' => $sample,
            'dbError' => $dbError,
            'plans' => config('factory.plans'),
        ]);
    }
}
