<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\Target;
use App\Models\Teardown;
use App\Services\OutreachMailer;
use App\Services\TriggerCheck;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Signed-in home: active targets, latest teardowns, the outreach queue,
     * and the plan status, per the PRD's Dashboard page.
     */
    public function index(): View
    {
        $user = Auth::user();

        return view('dashboard', [
            'user' => $user,
            'plan' => $user->plan(),
            'targets' => $user->targets()->orderByDesc('created_at')->get(),
            'teardowns' => Teardown::whereHas('target', function ($query) use ($user) {
                $query->where('user_id', $user->id);
            })->orderByDesc('generated_at')->take(5)->get(),
            'messages' => Message::whereHas('teardown.target', function ($query) use ($user) {
                $query->where('user_id', $user->id);
            })->orderByDesc('created_at')->take(5)->get(),
            'smtpConfigured' => OutreachMailer::configured(),
        ]);
    }

    /**
     * "Run checks": run every active target's rule now, the same engine the
     * scheduler calls every 15 minutes.
     */
    public function runChecks(): RedirectResponse
    {
        $user = Auth::user();
        $targets = $user->targets()->get();

        $check = new TriggerCheck();
        $triggers = 0;

        foreach ($targets as $target) {
            $result = $check->run($target);

            if ($result->isTrigger()) {
                $triggers++;
            }
        }

        return redirect()->route('dashboard')->with(
            'status',
            'Ran checks for '.count($targets).' target(s); '.$triggers.' trigger(s) found.'
        );
    }
}
