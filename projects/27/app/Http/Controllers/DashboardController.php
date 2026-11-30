<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('dashboard', [
            'user' => $user,
            'tasks' => $user->tasks()->orderBy('created_at', 'desc')->get(),
            'subscription' => $user->subscription('default'),
            'completed' => $user->tasks()->where('status', 'completed')->orderBy('updated_at', 'desc')->get(),
        ]);
    }
}
